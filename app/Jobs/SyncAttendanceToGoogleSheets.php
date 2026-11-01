<?php
namespace App\Jobs;

use App\Models\Attendance;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncAttendanceToGoogleSheets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $attendance;
    public $action;

    public function __construct(Attendance $attendance, $action)
    {
        $this->attendance = $attendance;
        $this->action     = $action;
    }

    public function handle()
    {
        try {
            $spreadsheetId = config('google.spreadsheet_id');
            if (!$spreadsheetId) return;

            $att  = $this->attendance->load('user');
            $rows = [[
                $att->user->name,
                $att->date->format('Y-m-d'),
                $att->check_in  ?: '',
                $att->check_out ?: '',
                $att->status_label,
                $att->work_hours ?: '',
                now()->format('H:i:s'),
            ]];

            GoogleAuthHelper::appendToSheet($spreadsheetId, 'Attendance!A:G', $rows);

        } catch (\Exception $e) {
            Log::error('SyncAttendanceToGoogleSheets: ' . $e->getMessage());
        }
    }
}
