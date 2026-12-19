<?php
namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Distributor;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales', only: ['index', 'show']),
            new Middleware('permission:create sales', only: ['create', 'store']),
        ];
    }

    public function index(Request $request)
    {
        $query = Sale::with(['user', 'warehouse', 'distributor', 'items']);

        if ($request->date_from) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to)   $query->whereDate('created_at', '<=', $request->date_to);
        if ($request->status)    $query->where('status', $request->status);
        if ($request->search)    $query->where(function($q) use ($request) {
            $q->where('reference', 'like', "%{$request->search}%")
              ->orWhere('customer_name', 'like', "%{$request->search}%");
        });

        $sales      = $query->latest()->paginate(20);
        $todayTotal = Sale::whereDate('created_at', today())->where('status', 'completed')->sum('net_total');
        return view('sales.index', compact('sales', 'todayTotal'));
    }

    public function create()
    {
        $products = Product::with(['category', 'warehouseStocks'])
            ->where('is_active', true)->where('quantity', '>', 0)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::defaultWarehouse();
        $distributors = Distributor::where('is_active', true)->orderBy('name')->get();
        return view('sales.create', compact('products', 'warehouses', 'defaultWarehouse', 'distributors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items'                  => 'required|array|min:1',
            'items.*.product_id'     => 'required|integer|exists:products,id',
            'items.*.quantity'       => 'required|integer|min:1',
            'customer_name'          => 'nullable|string|max:255',
            'customer_phone'         => 'nullable|string|max:20',
            'warehouse_id'           => 'nullable|exists:warehouses,id',
            'distributor_id'          => 'nullable|exists:distributors,id',
            'payment_method'         => 'required|in:cash,card,transfer',
            'discount'               => 'nullable|numeric|min:0|max:99999999.99',
            'notes'                  => 'nullable|string',
        ]);

        $sale = DB::transaction(function () use ($data) {
            $warehouse = !empty($data['warehouse_id'])
                ? Warehouse::whereKey($data['warehouse_id'])->where('is_active', true)->first()
                : Warehouse::where('is_default', true)->where('is_active', true)->first();
            if (!$warehouse) {
                throw ValidationException::withMessages(['warehouse_id' => 'المستودع المحدد غير نشط أو غير متاح.']);
            }
            $distributor = null;
            if (!empty($data['distributor_id'])) {
                $distributor = Distributor::whereKey($data['distributor_id'])->where('is_active', true)->first();
                if (!$distributor) {
                    throw ValidationException::withMessages(['distributor_id' => 'الموزع المحدد غير نشط أو غير متاح.']);
                }
            }

            $quantities = [];
            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantities[$productId] = isset($quantities[$productId])
                    ? $quantities[$productId] + (int) $item['quantity']
                    : (int) $item['quantity'];
            }

            $products = Product::whereIn('id', array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $warehouseStocks = WarehouseStock::where('warehouse_id', $warehouse->id)
                ->whereIn('product_id', array_keys($quantities))
                ->get()->keyBy('product_id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'أحد الأصناف المحددة غير متاح للبيع.',
                    ]);
                }
                $available = $warehouseStocks->has($productId)
                    ? $warehouseStocks->get($productId)->quantity
                    : 0;
                if ($available < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "الصنف [{$product->name}] - الكمية المتاحة في {$warehouse->name}: {$available} {$product->unit} فقط",
                    ]);
                }
                $total += $product->price * $quantity;
            }

            $discount = $data['discount'] ?? 0;
            if ($discount > $total) {
                throw ValidationException::withMessages([
                    'discount' => 'لا يمكن أن يتجاوز الخصم إجمالي الفاتورة.',
                ]);
            }

            $sale = Sale::create([
                'user_id'        => auth()->id(),
                'warehouse_id'   => $warehouse->id,
                'distributor_id'  => $distributor ? $distributor->id : null,
                'reference'      => Sale::generateReference(),
                'customer_name'  => $data['customer_name'] ?? ($distributor ? $distributor->name : null),
                'customer_phone' => $data['customer_phone'] ?? ($distributor ? $distributor->phone : null),
                'payment_method' => $data['payment_method'],
                'discount'       => $discount,
                'notes'          => $data['notes'] ?? null,
                'total'          => $total,
                'net_total'      => $total - $discount,
            ]);

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $subtotal = $product->price * $quantity;

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $quantity,
                    'price'      => $product->price,
                    'cost'       => $product->cost,
                    'subtotal'   => $subtotal,
                ]);

                if (!$product->deductStock($quantity, $sale->reference, auth()->id(), 'sale', $warehouse->id)) {
                    throw ValidationException::withMessages([
                        'items' => "لم تعد الكمية المطلوبة من [{$product->name}] متاحة في المستودع المحدد.",
                    ]);
                }
            }

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('success', 'تم تسجيل عملية البيع بنجاح');
    }

    public function show(Sale $sale)
    {
        $sale->load(['items.product', 'user', 'warehouse', 'distributor']);
        return view('sales.show', compact('sale'));
    }
}
