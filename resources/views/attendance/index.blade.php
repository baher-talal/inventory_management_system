@extends('layouts.app')
@section('title', 'الحضور والانصراف')
@section('page-title', 'الحضور والانصراف')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl"><div class="card text-center py-3 border-success"><div class="fs-2 fw-700 text-success">{{ $summary['present'] }}</div><small class="text-muted">حاضر</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-warning"><div class="fs-2 fw-700 text-warning">{{ $summary['late'] }}</div><small class="text-muted">متأخر</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-danger"><div class="fs-2 fw-700 text-danger">{{ $summary['absent'] }}</div><small class="text-muted">غائب</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-info"><div class="fs-2 fw-700 text-info">{{ $summary['leave'] }}</div><small class="text-muted">إجازة</small></div></div>
    <div class="col-6 col-xl"><div class="card text-center py-3 border-secondary"><div class="fs-2 fw-700 text-secondary">{{ $summary['unrecorded'] }}</div><small class="text-muted">لم يسجل</small></div></div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label for="attendanceDate" class="form-label small">التاريخ</label>
                <input id="attendanceDate" type="date" name="date" class="form-control form-control-sm" value="{{ $date->format('Y-m-d') }}">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="attendanceSearch" class="form-label small">بحث باسم الموظف</label>
                <input id="attendanceSearch" type="search" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="اكتب اسم الموظف">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="attendanceStatus" class="form-label small">الحالة</label>
                <select id="attendanceStatus" name="status" class="form-select form-select-sm">
                    <option value="">كل الحالات</option>
                    <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>حاضر</option>
                    <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>متأخر</option>
                    <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>غائب</option>
                    <option value="leave" {{ request('status') === 'leave' ? 'selected' : '' }}>إجازة</option>
                    <option value="unrecorded" {{ request('status') === 'unrecorded' ? 'selected' : '' }}>لم يسجل</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3 d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>بحث</button>
                <a href="{{ route('attendance.index', ['date' => $date->format('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm">مسح</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <span><i class="bi bi-calendar-check me-2"></i>سجل {{ $date->format('l، d M Y') }}</span>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('attendance.export', ['date' => $date->format('Y-m-d')]) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>تصدير CSV</a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>طباعة</button>
            @can('manage attendance')
                @if($date->format('Y-m-d') <= today()->format('Y-m-d'))
                <form action="{{ route('attendance.mark-absent') }}" method="POST" class="m-0" onsubmit="return confirm('تسجيل غياب الموظفين غير المسجلين؟')">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                    <button class="btn btn-danger btn-sm"><i class="bi bi-x-circle me-1"></i>تسجيل الغياب لغير المسجلين</button>
                </form>
                @endif
            @endcan
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>الموظف</th><th>الدور</th><th>الحضور</th><th>الانصراف</th><th>مدة العمل</th><th>الحالة</th>@can('manage attendance')<th>إجراءات</th>@endcan</tr></thead>
            <tbody>
            @forelse($rows as $row)
            @php $att = $row['attendance']; $user = $row['user']; @endphp
            <tr>
                <td class="fw-600">{{ $user->name }}</td>
                <td><span class="badge bg-light text-dark">{{ $user->getRoleNames()->first() ?: '—' }}</span></td>
                <td class="text-success fw-600">{{ $att ? $att->check_in : '—' }}</td>
                <td class="text-danger fw-600">{{ $att ? $att->check_out : '—' }}</td>
                <td><small class="text-muted">{{ $att ? ($att->work_hours ?: '—') : '—' }}</small></td>
                <td>
                    @if($att)<span class="badge bg-{{ $att->status_color }}">{{ $att->status_label }}</span>
                    @else<span class="badge bg-secondary">لم يسجل</span>@endif
                </td>
                @can('manage attendance')
                <td>
                    <button type="button" class="btn btn-sm btn-outline-primary edit-attendance"
                        data-user-id="{{ $user->id }}"
                        data-user-name="{{ $user->name }}"
                        data-date="{{ $date->format('Y-m-d') }}"
                        data-status="{{ $att ? $att->status : 'present' }}"
                        data-check-in="{{ $att && $att->check_in ? substr($att->check_in, 0, 5) : '' }}"
                        data-check-out="{{ $att && $att->check_out ? substr($att->check_out, 0, 5) : '' }}"
                        data-notes="{{ $att ? $att->notes : '' }}"
                        data-bs-toggle="modal" data-bs-target="#attendanceEditModal">
                        <i class="bi bi-pencil"></i> تعديل
                    </button>
                </td>
                @endcan
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-4 text-muted"><i class="bi bi-search fs-2 d-block mb-2"></i>لا توجد نتائج تطابق البحث</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@can('manage attendance')
<div class="modal fade" id="attendanceEditModal" tabindex="-1" aria-labelledby="attendanceEditTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('attendance.record') }}">
                @csrf
                <input type="hidden" name="user_id" id="editAttendanceUserId">
                <input type="hidden" name="date" id="editAttendanceDate">
                <div class="modal-header">
                    <h5 class="modal-title" id="attendanceEditTitle">تعديل سجل الحضور</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><strong id="editAttendanceUserName"></strong></div>
                    <div class="mb-3">
                        <label for="editAttendanceStatus" class="form-label">الحالة</label>
                        <select id="editAttendanceStatus" name="status" class="form-select" required>
                            <option value="present">حاضر</option><option value="late">متأخر</option><option value="absent">غائب</option><option value="leave">إجازة</option>
                        </select>
                        <small class="text-muted">عند اختيار «حاضر» سيُحدد التأخير تلقائيًا بحسب وقت بدء الدوام.</small>
                    </div>
                    <div class="row g-3">
                        <div class="col-6"><label for="editAttendanceCheckIn" class="form-label">وقت الحضور</label><input id="editAttendanceCheckIn" type="time" name="check_in" class="form-control"></div>
                        <div class="col-6"><label for="editAttendanceCheckOut" class="form-label">وقت الانصراف</label><input id="editAttendanceCheckOut" type="time" name="check_out" class="form-control"></div>
                    </div>
                    <div class="mt-3"><label for="editAttendanceNotes" class="form-label">ملاحظات</label><textarea id="editAttendanceNotes" name="notes" class="form-control" rows="2" maxlength="2000"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button class="btn btn-primary">حفظ السجل</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
document.querySelectorAll('.edit-attendance').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('editAttendanceUserId').value = this.dataset.userId;
        document.getElementById('editAttendanceDate').value = this.dataset.date;
        document.getElementById('editAttendanceUserName').textContent = this.dataset.userName;
        document.getElementById('editAttendanceStatus').value = this.dataset.status;
        document.getElementById('editAttendanceCheckIn').value = this.dataset.checkIn;
        document.getElementById('editAttendanceCheckOut').value = this.dataset.checkOut;
        document.getElementById('editAttendanceNotes').value = this.dataset.notes;
    });
});
</script>
@endpush
