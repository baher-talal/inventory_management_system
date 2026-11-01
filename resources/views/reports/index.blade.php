@extends('layouts.app')
@section('title', 'التقارير')
@section('page-title', 'التقارير')
@section('content')
<div class="row g-3">
    <div class="col-md-6"><a href="{{ route('reports.sales') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body d-flex align-items-center gap-3"><i class="bi bi-graph-up-arrow fs-2 text-primary"></i><div><h5 class="mb-1">تقرير المبيعات والأرباح</h5><small class="text-muted">فلترة حسب الفترة ومراجعة الإيرادات والتكاليف</small></div></div></a></div>
    <div class="col-md-6"><a href="{{ route('reports.inventory') }}" class="card h-100 text-decoration-none text-reset"><div class="card-body d-flex align-items-center gap-3"><i class="bi bi-clipboard-data fs-2 text-success"></i><div><h5 class="mb-1">تقرير المخزون</h5><small class="text-muted">قيمة المخزون وحالة الكميات المتاحة</small></div></div></a></div>
</div>
@endsection
