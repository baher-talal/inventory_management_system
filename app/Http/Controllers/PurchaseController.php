<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchases', only: ['index', 'show']),
            new Middleware('permission:create purchases', only: ['create', 'store']),
        ];
    }

    public function index()
    {
        $purchases = Purchase::with(['supplier', 'warehouse', 'user', 'items'])->latest()->paginate(20);
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products  = Product::with('warehouseStocks')->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::defaultWarehouse();
        return view('purchases.create', compact('suppliers', 'products', 'warehouses', 'defaultWarehouse'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'        => 'nullable|exists:suppliers,id',
            'warehouse_id'       => 'nullable|exists:warehouses,id',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_cost'  => 'required|numeric|min:0|max:99999999.99',
            'notes'              => 'nullable|string',
        ]);

        $purchase = DB::transaction(function () use ($data) {
            $warehouse = !empty($data['warehouse_id'])
                ? Warehouse::whereKey($data['warehouse_id'])->where('is_active', true)->first()
                : Warehouse::where('is_default', true)->where('is_active', true)->first();
            if (!$warehouse) {
                throw ValidationException::withMessages(['warehouse_id' => 'المستودع المحدد غير نشط أو غير متاح.']);
            }

            $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($data['items'] as $index => $item) {
                $product = $products->get($item['product_id']);
                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'الصنف المحدد غير متاح للتوريد.',
                    ]);
                }
            }

            if (!empty($data['supplier_id'])) {
                if (!Supplier::whereKey($data['supplier_id'])->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages(['supplier_id' => 'المورد المحدد غير نشط.']);
                }
            }

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'] ?? null,
                'warehouse_id' => $warehouse->id,
                'user_id'     => auth()->id(),
                'reference'   => Purchase::generateReference(),
                'total'       => 0,
                'notes'       => $data['notes'] ?? null,
            ]);

            $total = 0;
            foreach ($data['items'] as $item) {
                $product  = $products->get($item['product_id']);
                $qty      = (int) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];
                $subtotal = round($qty * $unitCost, 2);

                $purchase->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $qty,
                    'unit_cost'  => $unitCost,
                    'subtotal'   => $subtotal,
                ]);

                // متوسط التكلفة الموزونة
                $newQty  = $product->quantity + $qty;
                $avgCost = $newQty > 0
                    ? (($product->quantity * $product->cost) + ($qty * $unitCost)) / $newQty
                    : $unitCost;
                $product->update(['cost' => round($avgCost, 2)]);

                // إضافة للمخزون - تمر عبر Product::addStock دائماً
                // النتيجة: حركة واحدة فقط في stock_movements مع reference الفاتورة
                $product->addStock(
                    $qty,
                    'توريد',
                    auth()->id(),
                    $data['notes'] ?? null,
                    $purchase->reference,
                    $warehouse->id
                );

                $total += $subtotal;
            }

            $purchase->update(['total' => $total]);
            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "✅ تم تسجيل فاتورة التوريد [{$purchase->reference}] وإضافة الكميات للمخزون");
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'warehouse', 'user', 'items.product']);
        return view('purchases.show', compact('purchase'));
    }
}
