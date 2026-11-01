@extends('layouts.app')
@section('title', 'تقرير الحضور')
@section('page-title', 'تقرير الحضور الشهري')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl"><div class="card text-center py-3 border-success"><div class="fs-3 fw-700 text-success">{{ $totals['present'] }}</div><small class="text-muted">حاضر</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-warning"><div class="fs-3 fw-700 text-warning">{{ $totals['late'] }}</div><small class="text-muted">متأخر</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-danger"><div class="fs-3 fw-700 text-danger">{{ $totals['absent'] }}</div><small class="text-muted">غائب</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-info"><div class="fs-3 fw-700 text-info">{{ $totals['leave'] }}</div><small class="text-muted">إجازة</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-primary"><div class="fs-3 fw-700 text-primary">{{ floor($totals['minutes'] / 60) }}س {{ $totals['minutes'] % 60 }}د</div><small class="text-muted">إجمالي ساعات العمل</small></div></div>
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-5 col-md-3">
                <label for="reportMonth" class="form-label small">الشهر</label>
                <select id="reportMonth" name="month" class="form-select form-select-sm">
                    @foreach(range(1,12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-md-2">
                <label for="reportYear" class="form-label small">السنة</label>
                <select id="reportYear" name="year" class="form-select form-select-sm">
                    @foreach(range(now()->year, now()->year-5) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3 col-md-2"><button class="btn btn-primary btn-sm w-100">عرض التقرير</button></div>
            <div class="col-sm-6 col-md-3"><a href="{{ route('attendance.report.export', ['month' => $month, 'year' => $year]) }}" class="btn btn-outline-success btn-sm w-100"><i class="bi bi-download me-1"></i>تصدير CSV</a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header py-3">ملخص الموظفين — {{ \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F Y') }}</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead class="table-light">
                <tr><th>الموظف</th><th class="text-success text-center">حاضر</th><th class="text-warning text-center">متأخر</th><th class="text-danger text-center">غائب</th><th class="text-info text-center">إجازة</th><th class="text-center">إجمالي السجلات</th><th class="text-center">ساعات العمل</th></tr>
            </thead>
            <tbody>
            @forelse($users as $user)
            @php
                $atts = $user->attendances;
                $present = $atts->where('status', 'present')->count();
                $late = $atts->where('status', 'late')->count();
                $absent = $atts->where('status', 'absent')->count();
                $leave = $atts->where('status', 'leave')->count();
                $minutes = $atts->sum(function ($attendance) { return $attendance->work_minutes; });
            @endphp
            <tr>
                <td class="fw-600">{{ $user->name }}<br><small class="text-muted">{{ $user->getRoleNames()->first() ?: '—' }}</small></td>
                <td class="text-center text-success fw-700">{{ $present }}</td>
                <td class="text-center text-warning fw-700">{{ $late }}</td>
                <td class="text-center text-danger fw-700">{{ $absent }}</td>
                <td class="text-center text-info fw-700">{{ $leave }}</td>
                <td class="text-center fw-700">{{ $atts->count() }}</td>
                <td class="text-center">{{ floor($minutes / 60) }}س {{ $minutes % 60 }}د</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد بيانات لهذا الشهر</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
