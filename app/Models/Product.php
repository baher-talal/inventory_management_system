<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendLowStockAlert;
use App\Jobs\SyncProductToGoogleSheets;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'sku', 'barcode', 'description',
        'quantity', 'min_quantity', 'price', 'cost', 'unit', 'is_active'
    ];

    protected $casts = ['is_active' => 'boolean', 'price' => 'float', 'cost' => 'float'];

    protected static function booted()
    {
        static::created(function ($product) {
            $warehouse = Warehouse::defaultWarehouse();
            WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_id' => $product->id],
                ['quantity' => $product->quantity]
            );
        });
    }

    public function category()       { return $this->belongsTo(Category::class); }
    public function stockMovements() { return $this->hasMany(StockMovement::class); }
    public function saleItems()      { return $this->hasMany(SaleItem::class); }
    public function purchaseItems()  { return $this->hasMany(PurchaseItem::class); }
    public function transferItems()  { return $this->hasMany(StockTransferItem::class); }
    public function warehouseStocks() { return $this->hasMany(WarehouseStock::class); }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->min_quantity;
    }

    /**
     * خصم كمية من المخزون وتسجيل الحركة.
     * تُستدعى من: SaleController
     */
    public function deductStock(int $qty, string $reference, int $userId, string $reason = 'sale', ?int $warehouseId = null): bool
    {
        $warehouse = $warehouseId ? Warehouse::findOrFail($warehouseId) : Warehouse::defaultWarehouse();
        $deducted = DB::transaction(function () use ($qty, $reference, $userId, $reason, $warehouse) {
            $product = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_id' => $this->id],
                ['quantity' => 0]
            );
            $lockedStock = WarehouseStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            if ($lockedStock->quantity < $qty) {
                return false;
            }

            $before = $lockedStock->quantity;
            $lockedStock->decrement('quantity', $qty);
            $product->decrement('quantity', $qty);

            StockMovement::create([
                'product_id'      => $this->id,
                'user_id'         => $userId,
                'warehouse_id'    => $warehouse->id,
                'type'            => 'out',
                'quantity'        => $qty,
                'quantity_before' => $before,
                'quantity_after'  => $before - $qty,
                'reason'          => $reason,
                'reference'       => $reference,
            ]);

            return true;
        });

        if (!$deducted) {
            return false;
        }

        $this->refresh();

        if ($this->isLowStock()) {
            dispatch(new SendLowStockAlert($this));
        }

        dispatch(new SyncProductToGoogleSheets($this));

        return true;
    }

    /**
     * إضافة كمية للمخزون وتسجيل الحركة.
     *
     * تُستدعى من 3 أماكن مختلفة — كلها تمر هنا:
     *   1. ProductController::store   → رصيد افتتاحي عند إنشاء صنف جديد
     *   2. StockController::addStock  → إضافة يدوية من صفحة حركة المخزون
     *   3. PurchaseController::store  → توريد من فاتورة مورد
     *
     * @param int    $qty       الكمية المضافة
     * @param string $reason    سبب الإضافة (يظهر في سجل الحركات)
     * @param int    $userId    معرف المستخدم المسؤول
     * @param string $notes     ملاحظات إضافية (اختياري)
     * @param string $reference رقم مرجعي للربط بفاتورة (اختياري)
     */
    public function addStock(int $qty, string $reason, int $userId, ?string $notes = null, ?string $reference = null, ?int $warehouseId = null): void
    {
        $warehouse = $warehouseId ? Warehouse::findOrFail($warehouseId) : Warehouse::defaultWarehouse();

        DB::transaction(function () use ($qty, $reason, $userId, $notes, $reference, $warehouse) {
            $product = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_id' => $this->id],
                ['quantity' => 0]
            );
            $stock = WarehouseStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $before = $stock->quantity;

            $stock->increment('quantity', $qty);
            $product->increment('quantity', $qty);
            StockMovement::create([
                'product_id'      => $this->id,
                'user_id'         => $userId,
                'warehouse_id'    => $warehouse->id,
                'type'            => 'in',
                'quantity'        => $qty,
                'quantity_before' => $before,
                'quantity_after'  => $before + $qty,
                'reason'          => $reason,
                'reference'       => $reference,
                'notes'           => $notes,
            ]);
        });

        $this->refresh();
        dispatch(new SyncProductToGoogleSheets($this));
    }

    public function adjustStock(int $newQuantity, int $warehouseId, int $userId, string $notes): void
    {
        DB::transaction(function () use ($newQuantity, $warehouseId, $userId, $notes) {
            $product = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $this->id],
                ['quantity' => 0]
            );
            $stock = WarehouseStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $before = $stock->quantity;
            $difference = $newQuantity - $before;

            if ($difference > 0) {
                $stock->increment('quantity', $difference);
                $product->increment('quantity', $difference);
            } elseif ($difference < 0) {
                $stock->decrement('quantity', abs($difference));
                $product->decrement('quantity', abs($difference));
            }

            StockMovement::create([
                'product_id' => $this->id,
                'user_id' => $userId,
                'warehouse_id' => $warehouseId,
                'type' => 'adjustment',
                'quantity' => abs($difference),
                'quantity_before' => $before,
                'quantity_after' => $newQuantity,
                'reason' => 'تسوية مخزون',
                'notes' => $notes,
            ]);
        });

        $this->refresh();
        dispatch(new SyncProductToGoogleSheets($this));
    }

    public static function generateSku(): string
    {
        return 'SKU-' . strtoupper(uniqid());
    }
}
