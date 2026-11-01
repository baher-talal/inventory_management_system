@extends('layouts.app')
@section('title', 'لوحة التحكم')
@section('page-title', 'لوحة التحكم')

@section('content')
{{-- Stats Row --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#1a237e,#283593)">
            <p>إجمالي الأصناف</p>
            <h3>{{ number_format($totalProducts) }}</h3>
            <small>صنف نشط في المخزون</small>
            <i class="bi bi-box-seam stat-icon"></i>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#c62828,#e53935)">
            <p>أصناف تحت الحد الأدنى</p>
            <h3>{{ number_format($lowStockProducts) }}</h3>
            <small>تحتاج إعادة توريد</small>
            <i class="bi bi-exclamation-triangle stat-icon"></i>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#7f1d1d,#b91c1c)">
            <p>أصناف نفدت</p>
            <h3>{{ number_format($outOfStockProducts) }}</h3>
            <small>تحتاج إعادة توريد عاجلة</small>
            <i class="bi bi-box stat-icon"></i>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#1b5e20,#388e3c)">
            <p>مبيعات اليوم</p>
            <h3>{{ number_format($todaySales, 0) }} ج</h3>
            <small>{{ $todaySalesCount }} عملية بيع</small>
            <i class="bi bi-cash-stack stat-icon"></i>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#4a148c,#7b1fa2)">
            <p>مبيعات الشهر</p>
            <h3>{{ number_format($monthSales, 0) }} ج</h3>
            <small>{{ $presentToday }}/{{ $totalUsers }} موظف حاضر</small>
            <i class="bi bi-graph-up stat-icon"></i>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card" style="background:linear-gradient(135deg,#006064,#00838f)">
            <p>قيمة المخزون بالتكلفة</p>
            <h3>{{ number_format($inventoryValue, 0) }} ج</h3>
            <small>قيمة الأصناف النشطة المتاحة</small>
            <i class="bi bi-wallet2 stat-icon"></i>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="d-flex flex-wrap gap-2">
            @can('create sales')<a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i>بيع جديد</a>@endcan
            @can('create purchases')<a href="{{ route('purchases.create') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down me-1"></i>تسجيل توريد</a>@endcan
            @can('view reports')<a href="{{ route('reports.inventory') }}" class="btn btn-outline-secondary"><i class="bi bi-clipboard-data me-1"></i>تقرير المخزون</a>@endcan
        </div>
    </div>
    {{-- Sales Chart --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-bar-chart me-2 text-primary"></i>المبيعات - آخر 7 أيام</span>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>

    {{-- Low Stock Alert --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-exclamation-triangle me-2 text-danger"></i>تنبيهات نقص المخزون</span>
                <span class="badge bg-danger">{{ number_format($lowStockProducts) }}</span>
            </div>
            <div class="card-body p-0" style="max-height:320px;overflow-y:auto">
                @forelse($lowStockItems as $product)
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <div class="flex-grow-1">
                        <div class="fw-600 small">{{ $product->name }}</div>
                        <div class="text-muted" style="font-size:.75rem">{{ $product->sku }}</div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-danger">{{ $product->quantity }} {{ $product->unit }}</span>
                        <div class="text-muted" style="font-size:.7rem">من {{ $product->min_quantity }}</div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4 text-success">
                    <i class="bi bi-check-circle fs-2"></i>
                    <p class="mb-0 small mt-2">كل الأصناف متوفرة ✅</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Sales --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-receipt me-2 text-success"></i>آخر المبيعات</span>
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-primary">عرض الكل</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>المرجع</th><th>العميل</th><th>الإجمالي</th><th>الوقت</th></tr></thead>
                    <tbody>
                    @forelse($recentSales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" class="text-decoration-none fw-600">{{ $sale->reference }}</a></td>
                        <td>{{ $sale->customer_name ?? 'عميل نقدي' }}</td>
                        <td class="text-success fw-600">{{ number_format($sale->net_total, 2) }} ج</td>
                        <td><small class="text-muted">{{ $sale->created_at->diffForHumans() }}</small></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-3 text-muted">لا توجد مبيعات اليوم</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Recent Movements --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3">
                <span><i class="bi bi-arrow-left-right me-2 text-info"></i>آخر حركات المخزون</span>
                <a href="{{ route('stock.index') }}" class="btn btn-sm btn-outline-primary">عرض الكل</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>الصنف</th><th>النوع</th><th>الكمية</th><th>الوقت</th></tr></thead>
                    <tbody>
                    @forelse($recentMovements as $mv)
                    <tr>
                        <td class="small fw-600">{{ Str::limit($mv->product->name, 20) }}</td>
                        <td><span class="badge bg-{{ $mv->type_color }}">{{ $mv->type_label }}</span></td>
                        <td class="fw-600 {{ $mv->type === 'in' ? 'text-success' : 'text-danger' }}">
                            {{ $mv->type === 'in' ? '+' : '-' }}{{ $mv->quantity }}
                        </td>
                        <td><small class="text-muted">{{ $mv->created_at->diffForHumans() }}</small></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-3 text-muted">لا توجد حركات</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($salesChart->pluck('date')) !!},
        datasets: [{
            label: 'المبيعات (جنيه)',
            data: {!! json_encode($salesChart->pluck('total')) !!},
            backgroundColor: 'rgba(26,35,126,0.7)',
            borderColor: '#1a237e',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString('ar-EG') + ' ج' } } }
    }
});
</script>
@endpush
