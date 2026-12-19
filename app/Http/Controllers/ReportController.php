<?php
namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view reports'),
        ];
    }

    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        $dates = $this->validatedDateRange($request);
        $from = isset($dates['date_from']) ? Carbon::parse($dates['date_from']) : now()->startOfMonth();
        $to   = isset($dates['date_to']) ? Carbon::parse($dates['date_to']) : now()->endOfMonth();

        $sales = Sale::with(['items.product', 'user'])
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->where('status', 'completed')
            ->latest()
            ->get();

        $totalRevenue = $sales->sum('net_total');

        // PHP 7.3 compatible - no fn()
        $totalCost = 0;
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $totalCost += $item->cost * $item->quantity;
            }
        }

        $totalProfit = $totalRevenue - $totalCost;

        return view('reports.sales', compact('sales', 'totalRevenue', 'totalCost', 'totalProfit', 'from', 'to'));
    }

    public function exportSales(Request $request)
    {
        $dates = $this->validatedDateRange($request);
        $from = isset($dates['date_from']) ? Carbon::parse($dates['date_from'])->startOfDay() : now()->startOfMonth();
        $to = isset($dates['date_to']) ? Carbon::parse($dates['date_to'])->endOfDay() : now()->endOfMonth();

        return response()->streamDownload(function () use ($from, $to) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['رقم الفاتورة', 'التاريخ', 'العميل', 'الهاتف', 'الأصناف', 'الإجمالي', 'الخصم', 'الصافي', 'طريقة الدفع', 'المستخدم']);

            Sale::with(['user', 'items'])
                ->whereBetween('created_at', [$from, $to])
                ->where('status', 'completed')
                ->orderBy('id')
                ->chunk(500, function ($sales) use ($output) {
                    foreach ($sales as $sale) {
                        fputcsv($output, [
                            $sale->reference,
                            $sale->created_at->format('Y-m-d H:i:s'),
                            $this->safeCsvText($sale->customer_name),
                            $this->safeCsvText($sale->customer_phone),
                            $sale->items->count(),
                            $sale->total,
                            $sale->discount,
                            $sale->net_total,
                            $sale->payment_method,
                            $this->safeCsvText($sale->user->name ?? ''),
                        ]);
                    }
                });

            fclose($output);
        }, 'sales-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function inventory()
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        // PHP 7.3 compatible - no fn()
        $totalValue = 0;
        foreach ($products as $p) {
            $totalValue += $p->quantity * $p->cost;
        }

        $totalProducts = $products->count();
        $lowStock      = $products->filter(function ($p) {
            return $p->isLowStock();
        })->count();

        return view('reports.inventory', compact('products', 'totalValue', 'totalProducts', 'lowStock'));
    }

    public function exportInventory()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['الصنف', 'SKU', 'الباركود', 'الفئة', 'الكمية', 'الحد الأدنى', 'سعر البيع', 'التكلفة', 'قيمة المخزون', 'الحالة']);

            Product::with('category')
                ->where('is_active', true)
                ->orderBy('id')
                ->chunk(500, function ($products) use ($output) {
                    foreach ($products as $product) {
                        fputcsv($output, [
                            $this->safeCsvText($product->name),
                            $this->safeCsvText($product->sku),
                            $this->safeCsvText($product->barcode),
                            $this->safeCsvText($product->category->name ?? ''),
                            $product->quantity,
                            $product->min_quantity,
                            $product->price,
                            $product->cost,
                            $product->quantity * $product->cost,
                            $product->quantity == 0 ? 'نفد' : ($product->isLowStock() ? 'منخفض' : 'طبيعي'),
                        ]);
                    }
                });

            fclose($output);
        }, 'inventory-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvText($value)
    {
        $value = (string) $value;
        if (preg_match('/^[\x00-\x20]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    private function validatedDateRange(Request $request)
    {
        $dates = $request->validate([
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ]);

        if (!empty($dates['date_from']) && !empty($dates['date_to']) && $dates['date_to'] < $dates['date_from']) {
            throw ValidationException::withMessages([
                'date_to' => 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية أو مساويًا له.',
            ]);
        }

        return $dates;
    }
}
