<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\ValidationException;

class StockController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view stock', only: ['index', 'adjustments']),
            new Middleware('permission:manage stock', only: ['addStock', 'adjustment']),
        ];
    }

    public function index(Request $request)
    {
        $query = StockMovement::with(['product', 'user']);

        if ($request->product_id) $query->where('product_id', $request->product_id);
        if ($request->type)       $query->where('type', $request->type);
        if ($request->warehouse_id) $query->where('warehouse_id', $request->warehouse_id);
        if ($request->date_from)  $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to)    $query->whereDate('created_at', '<=', $request->date_to);

        $movements = $query->with(['warehouse', 'relatedWarehouse'])->latest()->paginate(30);
        $products  = Product::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::defaultWarehouse();

        return view('stock.index', compact('movements', 'products', 'warehouses', 'defaultWarehouse'));
    }

    public function adjustments()
    {
        $products = Product::with('warehouseStocks')->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::defaultWarehouse();
        $adjustments = StockMovement::with(['product', 'user', 'warehouse'])
            ->where('type', 'adjustment')->latest()->paginate(20);

        return view('stock.adjustments', compact('products', 'warehouses', 'defaultWarehouse', 'adjustments'));
    }

    public function addStock(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'quantity'   => 'required|integer|min:1',
            'reason'     => 'required|string',
            'notes'      => 'nullable|string',
        ]);

        $warehouse = $this->activeWarehouse($data['warehouse_id'] ?? null);
        $product = Product::findOrFail($data['product_id']);
        $product->addStock(
            (int)$data['quantity'],
            $data['reason'],
            auth()->id(),
            $data['notes'] ?? null,
            null,
            $warehouse->id
        );

        return back()->with('success', "تم إضافة {$data['quantity']} {$product->unit} للصنف {$product->name} في {$warehouse->name}.");
    }

    public function adjustment(Request $request)
    {
        $data = $request->validate([
            'product_id'   => 'required|exists:products,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'new_quantity' => 'required|integer|min:0',
            'notes'        => 'required|string',
        ]);

        $warehouse = $this->activeWarehouse($data['warehouse_id'] ?? null);
        $product = Product::findOrFail($data['product_id']);
        $product->adjustStock((int) $data['new_quantity'], $warehouse->id, auth()->id(), $data['notes']);

        return back()->with('success', "تمت تسوية مخزون {$product->name} في {$warehouse->name} إلى {$data['new_quantity']} {$product->unit}.");
    }

    private function activeWarehouse($warehouseId = null)
    {
        $warehouse = $warehouseId
            ? Warehouse::whereKey($warehouseId)->where('is_active', true)->first()
            : Warehouse::where('is_default', true)->where('is_active', true)->first();

        if (!$warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'المستودع المحدد غير نشط أو غير متاح.',
            ]);
        }

        return $warehouse;
    }
}
