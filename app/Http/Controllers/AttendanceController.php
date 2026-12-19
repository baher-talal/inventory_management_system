<?php

namespace App\Http\Controllers;

use App\Jobs\SyncAttendanceToGoogleSheets;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view attendance', only: ['index', 'report', 'exportDay', 'exportReport']),
            new Middleware('permission:manage attendance', only: ['record', 'markAbsent']),
        ];
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'status' => 'nullable|in:present,late,absent,leave,unrecorded',
            'search' => 'nullable|string|max:255',
        ]);
        $date = isset($data['date']) ? Carbon::createFromFormat('Y-m-d', $data['date']) : today();
        $users = User::where('is_active', true)->with('roles')->orderBy('name')->get();
        $recordsByUser = Attendance::whereDate('date', $date->format('Y-m-d'))
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');

        $summary = [
            'present' => $recordsByUser->where('status', 'present')->count(),
            'late' => $recordsByUser->where('status', 'late')->count(),
            'absent' => $recordsByUser->where('status', 'absent')->count(),
            'leave' => $recordsByUser->where('status', 'leave')->count(),
            'unrecorded' => max(0, $users->count() - $recordsByUser->count()),
        ];

        $rows = $users->map(function ($user) use ($recordsByUser) {
            return ['user' => $user, 'attendance' => $recordsByUser->get($user->id)];
        });

        if (!empty($data['search'])) {
            $search = mb_strtolower($data['search']);
            $rows = $rows->filter(function ($row) use ($search) {
                return mb_strpos(mb_strtolower($row['user']->name), $search) !== false;
            });
        }
        if (!empty($data['status'])) {
            $status = $data['status'];
            $rows = $rows->filter(function ($row) use ($status) {
                return $status === 'unrecorded'
                    ? $row['attendance'] === null
                    : ($row['attendance'] && $row['attendance']->status === $status);
            });
        }

        return view('attendance.index', compact('rows', 'date', 'summary'));
    }

    public function checkIn()
    {
        $attendance = DB::transaction(function () {
            User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $existing = Attendance::where('user_id', auth()->id())->where('date', today())->first();
            if ($existing && ($existing->check_in || $existing->status === 'leave')) {
                return null;
            }

            $time = now()->format('H:i:s');
            $lateAfter = config('app.attendance_late_after', '09:15');
            $status = substr($time, 0, 5) > $lateAfter ? 'late' : 'present';

            if ($existing) {
                $existing->update(['check_in' => $time, 'status' => $status]);
                return $existing;
            }

            return Attendance::create([
                'user_id' => auth()->id(),
                'date' => today(),
                'check_in' => $time,
                'status' => $status,
            ]);
        });

        if (!$attendance) {
            return back()->with('error', 'تم تسجيل حضورك بالفعل اليوم');
        }

        dispatch(new SyncAttendanceToGoogleSheets($attendance, 'check_in'));
        $message = $attendance->status === 'late' ? 'تم تسجيل الحضور - أنت متأخر' : 'تم تسجيل الحضور';

        return back()->with('success', $message . ' - ' . now()->format('H:i'));
    }

    public function checkOut()
    {
        $attendance = Attendance::where('user_id', auth()->id())
            ->where('date', today())
            ->whereIn('status', ['present', 'late'])
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->first();

        if (!$attendance) {
            return back()->with('error', 'لم يتم تسجيل حضورك اليوم أو تم تسجيل الانصراف بالفعل');
        }

        $attendance->update(['check_out' => now()->format('H:i:s')]);
        dispatch(new SyncAttendanceToGoogleSheets($attendance, 'check_out'));

        return back()->with('success', 'تم تسجيل الانصراف - ' . now()->format('H:i') . ' | مدة العمل: ' . $attendance->work_hours);
    }

    public function record(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'status' => 'required|in:present,late,absent,leave',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:2000',
        ]);

        $user = User::whereKey($data['user_id'])->where('is_active', true)->first();
        if (!$user) {
            return back()->with('error', 'لا يمكن تسجيل الحضور لموظف غير نشط');
        }
        if (!empty($data['check_in']) && !empty($data['check_out']) && $data['check_out'] <= $data['check_in']) {
            return back()->withInput()->withErrors(['check_out' => 'يجب أن يكون وقت الانصراف بعد وقت الحضور.']);
        }

        $status = $data['status'];
        if ($status === 'present' && !empty($data['check_in'])) {
            $lateAfter = config('app.attendance_late_after', '09:15');
            $status = $data['check_in'] > $lateAfter ? 'late' : 'present';
        }

        $attendance = Attendance::updateOrCreate(
            ['user_id' => $user->id, 'date' => $data['date']],
            [
                'status' => $status,
                'check_in' => $data['check_in'] ?? null,
                'check_out' => $data['check_out'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );

        dispatch(new SyncAttendanceToGoogleSheets($attendance, 'manual_update'));

        return redirect()->route('attendance.index', ['date' => $data['date']])
            ->with('success', 'تم حفظ سجل الحضور والانصراف');
    }

    public function report(Request $request)
    {
        $filters = $this->validatedMonthYear($request);
        $month = $filters['month'];
        $year = $filters['year'];

        $users = User::where('is_active', true)->with(['roles', 'attendances' => function ($query) use ($month, $year) {
            $query->whereMonth('date', $month)->whereYear('date', $year);
        }])->orderBy('name')->get();

        $totals = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'minutes' => 0];
        foreach ($users as $user) {
            foreach ($user->attendances as $attendance) {
                if (isset($totals[$attendance->status])) {
                    $totals[$attendance->status]++;
                }
                $totals['minutes'] += $attendance->work_minutes;
            }
        }

        return view('attendance.report', compact('users', 'month', 'year', 'totals'));
    }

    public function markAbsent(Request $request)
    {
        $data = $request->validate([
            'date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ]);
        $date = $data['date'] ?? today()->format('Y-m-d');

        User::where('is_active', true)->select('id')->chunkById(100, function ($users) use ($date) {
            foreach ($users as $user) {
                Attendance::firstOrCreate(
                    ['user_id' => $user->id, 'date' => $date],
                    ['status' => 'absent']
                );
            }
        });

        return back()->with('success', 'تم تسجيل الغياب للموظفين الذين لا يملكون سجلًا لهذا اليوم');
    }

    public function exportDay(Request $request)
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = $data['date'] ?? today()->format('Y-m-d');

        return response()->streamDownload(function () use ($date) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['الموظف', 'البريد الإلكتروني', 'التاريخ', 'الحضور', 'الانصراف', 'مدة العمل بالدقائق', 'الحالة', 'ملاحظات']);

            $attendances = Attendance::whereDate('date', $date)->get()->keyBy('user_id');
            User::where('is_active', true)->orderBy('name')->chunk(500, function ($users) use ($output, $attendances, $date) {
                foreach ($users as $user) {
                    $attendance = $attendances->get($user->id);
                    fputcsv($output, [
                        $this->safeCsvText($user->name),
                        $this->safeCsvText($user->email),
                        $date,
                        $attendance ? $attendance->check_in : '',
                        $attendance ? $attendance->check_out : '',
                        $attendance ? $attendance->work_minutes : '',
                        $attendance ? $attendance->status_label : 'لم يسجل',
                        $this->safeCsvText($attendance ? $attendance->notes : ''),
                    ]);
                }
            });
            fclose($output);
        }, 'attendance-' . $date . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportReport(Request $request)
    {
        $filters = $this->validatedMonthYear($request);
        $month = $filters['month'];
        $year = $filters['year'];

        return response()->streamDownload(function () use ($month, $year) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['الموظف', 'البريد الإلكتروني', 'حاضر', 'متأخر', 'غائب', 'إجازة', 'سجلات مكتملة', 'ساعات العمل']);

            User::where('is_active', true)
                ->with(['attendances' => function ($query) use ($month, $year) {
                    $query->whereMonth('date', $month)->whereYear('date', $year);
                }])
                ->orderBy('name')
                ->chunk(500, function ($users) use ($output) {
                    foreach ($users as $user) {
                        $attendances = $user->attendances;
                        $minutes = $attendances->sum(function ($attendance) {
                            return $attendance->work_minutes;
                        });
                        fputcsv($output, [
                            $this->safeCsvText($user->name),
                            $this->safeCsvText($user->email),
                            $attendances->where('status', 'present')->count(),
                            $attendances->where('status', 'late')->count(),
                            $attendances->where('status', 'absent')->count(),
                            $attendances->where('status', 'leave')->count(),
                            $attendances->count(),
                            round($minutes / 60, 2),
                        ]);
                    }
                });
            fclose($output);
        }, sprintf('attendance-report-%04d-%02d.csv', $year, $month), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedMonthYear(Request $request)
    {
        return $request->validate([
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|between:' . (now()->year - 5) . ',' . now()->year,
        ]) + ['month' => now()->month, 'year' => now()->year];
    }

    private function safeCsvText($value)
    {
        $value = (string) $value;
        if (preg_match('/^[\x00-\x20]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
