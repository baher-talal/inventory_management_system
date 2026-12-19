<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProductController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view products', only: ['index', 'show']),
            new Middleware('permission:create products', only: ['create', 'store']),
            new Middleware('permission:edit products', only: ['edit', 'update']),
            new Middleware('permission:delete products', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%")
                  ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }
        if ($request->category_id) $query->where('category_id', $request->category_id);
        if ($request->status === 'low') $query->whereColumn('quantity', '<=', 'min_quantity');
        if ($request->status === 'out') $query->where('quantity', 0);

        $products   = $query->orderBy('name')->paginate(20);
        $categories = Category::all();
        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'sku'          => 'nullable|string|max:100|unique:products,sku',
            'barcode'      => 'nullable|string|max:100|unique:products,barcode',
            'category_id'  => 'nullable|exists:categories,id',
            'description'  => 'nullable|string',
            'quantity'     => 'required|integer|min:0',
            'min_quantity' => 'required|integer|min:0',
            'price'        => 'required|numeric|min:0',
            'cost'         => 'required|numeric|min:0',
            'unit'         => 'required|string|max:50',
        ]);

        if (empty($data['sku'])) {
            $data['sku'] = Product::generateSku();
        }

        // نحفظ الصنف بكمية 0 أولاً
        $initialQty = (int) $data['quantity'];
        $data['quantity'] = 0;
        $product = Product::create($data);

        // ثم نضيف الكمية عبر addStock عشان تتسجل في سجل الحركات
        if ($initialQty > 0) {
            $product->addStock($initialQty, 'رصيد افتتاحي', auth()->id(), 'تم الإضافة عند إنشاء الصنف');
        }

        return redirect()->route('products.show', $product)
            ->with('success', "✅ تم إضافة الصنف [{$product->name}]" . ($initialQty > 0 ? " وتسجيل {$initialQty} {$product->unit} كرصيد افتتاحي" : ''));
    }

    public function show(Product $product)
    {
        $product->load(['warehouseStocks.warehouse']);
        $movements = $product->stockMovements()->with(['user', 'warehouse', 'relatedWarehouse'])->latest()->paginate(20);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::defaultWarehouse();
        return view('products.show', compact('product', 'movements', 'warehouses', 'defaultWarehouse'));
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'sku'          => 'required|string|max:100|unique:products,sku,' . $product->id,
            'barcode'      => 'nullable|string|max:100|unique:products,barcode,' . $product->id,
            'category_id'  => 'nullable|exists:categories,id',
            'description'  => 'nullable|string',
            'min_quantity' => 'required|integer|min:0',
            'price'        => 'required|numeric|min:0',
            'cost'         => 'required|numeric|min:0',
            'unit'         => 'required|string|max:50',
            'is_active'    => 'boolean',
        ]);

        $product->update($data);
        return redirect()->route('products.index')->with('success', "✅ تم تعديل الصنف [{$product->name}]");
    }

    public function destroy(Product $product)
    {
        if ($product->saleItems()->exists() || $product->purchaseItems()->exists() || $product->transferItems()->exists()) {
            return back()->with('error', 'لا يمكن حذف صنف مرتبط بعمليات بيع أو توريد أو تحويل مخزون');
        }
        $name = $product->name;
        $product->delete();
        return redirect()->route('products.index')->with('success', "تم حذف الصنف [{$name}]");
    }
}
