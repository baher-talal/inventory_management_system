<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view transfers', only: ['index']),
            new Middleware('permission:manage transfers', only: ['create', 'store']),
        ];
    }

    public function index()
    {
        $transfers = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'user', 'items.product'])
            ->latest()->paginate(20);

        return view('transfers.index', compact('transfers'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('warehouseStocks')->where('is_active', true)->orderBy('name')->get();

        return view('transfers.create', compact('warehouses', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id|different:to_warehouse_id',
            'to_warehouse_id' => 'required|exists:warehouses,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $transfer = DB::transaction(function () use ($data) {
            $warehouses = Warehouse::whereIn('id', [
                $data['from_warehouse_id'], $data['to_warehouse_id'],
            ])->where('is_active', true)->get()->keyBy('id');
            if ($warehouses->count() !== 2) {
                throw ValidationException::withMessages([
                    'from_warehouse_id' => 'يجب اختيار مستودعين نشطين مختلفين.',
                ]);
            }

            $productIds = array_map('intval', array_column($data['items'], 'product_id'));
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($data['items'] as $index => $item) {
                if (!$products->has((int) $item['product_id']) || !$products->get((int) $item['product_id'])->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'الصنف المحدد غير متاح للتحويل.',
                    ]);
                }
            }

            $transfer = StockTransfer::create([
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'user_id' => auth()->id(),
                'reference' => StockTransfer::generateReference(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $index => $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];
                $product = $products->get($productId);

                foreach ([$data['from_warehouse_id'], $data['to_warehouse_id']] as $warehouseId) {
                    WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $warehouseId, 'product_id' => $productId],
                        ['quantity' => 0]
                    );
                }

                $stocks = WarehouseStock::where('product_id', $productId)
                    ->whereIn('warehouse_id', [$data['from_warehouse_id'], $data['to_warehouse_id']])
                    ->orderBy('warehouse_id')->lockForUpdate()->get()->keyBy('warehouse_id');
                $source = $stocks->get((int) $data['from_warehouse_id']);
                $destination = $stocks->get((int) $data['to_warehouse_id']);

                if ($source->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "الكمية المتاحة من [{$product->name}] في المستودع المصدر هي {$source->quantity} فقط.",
                    ]);
                }

                $sourceBefore = $source->quantity;
                $destinationBefore = $destination->quantity;
                $source->decrement('quantity', $quantity);
                $destination->increment('quantity', $quantity);

                $transfer->items()->create(['product_id' => $productId, 'quantity' => $quantity]);

                StockMovement::create([
                    'product_id' => $productId,
                    'user_id' => auth()->id(),
                    'warehouse_id' => $data['from_warehouse_id'],
                    'related_warehouse_id' => $data['to_warehouse_id'],
                    'type' => 'out',
                    'quantity' => $quantity,
                    'quantity_before' => $sourceBefore,
                    'quantity_after' => $sourceBefore - $quantity,
                    'reason' => 'تحويل مخزون صادر',
                    'reference' => $transfer->reference,
                    'notes' => $data['notes'] ?? null,
                ]);

                StockMovement::create([
                    'product_id' => $productId,
                    'user_id' => auth()->id(),
                    'warehouse_id' => $data['to_warehouse_id'],
                    'related_warehouse_id' => $data['from_warehouse_id'],
                    'type' => 'in',
                    'quantity' => $quantity,
                    'quantity_before' => $destinationBefore,
                    'quantity_after' => $destinationBefore + $quantity,
                    'reason' => 'تحويل مخزون وارد',
                    'reference' => $transfer->reference,
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            return $transfer;
        });

        return redirect()->route('transfers.index')
            ->with('success', "تم تسجيل التحويل {$transfer->reference} وتحديث أرصدة المستودعين.");
    }
}
