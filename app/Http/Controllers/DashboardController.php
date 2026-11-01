<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalProducts    = Product::where('is_active', true)->count();
        $lowStockProducts = Product::where('is_active', true)->whereColumn('quantity', '<=', 'min_quantity')->count();
        $outOfStockProducts = Product::where('is_active', true)->where('quantity', 0)->count();
        $inventoryValue = Product::where('is_active', true)->selectRaw('COALESCE(SUM(quantity * cost), 0) as value')->value('value');
        $todaySales       = Sale::whereDate('created_at', today())->where('status', 'completed')->sum('net_total');
        $todaySalesCount  = Sale::whereDate('created_at', today())->where('status', 'completed')->count();
        $monthSales       = Sale::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->where('status', 'completed')->sum('net_total');
        $totalUsers       = User::where('is_active', true)->count();
        $presentToday     = Attendance::where('date', today())->whereIn('status', ['present', 'late'])->count();

        $lowStockItems = Product::where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->with('category')
            ->orderBy('quantity')
            ->take(10)
            ->get();

        $recentMovements = StockMovement::with(['product', 'user'])
            ->latest()
            ->take(10)
            ->get();

        $recentSales = Sale::with(['user', 'items'])
            ->latest()
            ->take(5)
            ->get();

        $salesByDate = Sale::selectRaw('DATE(created_at) as sale_date, SUM(net_total) as total')
            ->whereBetween('created_at', [Carbon::now()->subDays(6)->startOfDay(), Carbon::now()->endOfDay()])
            ->where('status', 'completed')
            ->groupBy('sale_date')
            ->pluck('total', 'sale_date');

        $salesChart = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $salesChart->push([
                'date'  => $date->format('d/m'),
                'total' => (float) $salesByDate->get($date->format('Y-m-d'), 0),
            ]);
        }

        return view('dashboard.index', compact(
            'totalProducts', 'lowStockProducts', 'todaySales', 'todaySalesCount',
            'monthSales', 'totalUsers', 'presentToday', 'lowStockItems',
            'recentMovements', 'recentSales', 'salesChart', 'outOfStockProducts',
            'inventoryValue'
        ));
    }
}
