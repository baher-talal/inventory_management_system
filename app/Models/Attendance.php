<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    protected $fillable = ['user_id', 'date', 'check_in', 'check_out', 'status', 'notes'];
    protected $casts    = ['date' => 'date'];

    public function user() { return $this->belongsTo(User::class); }

    public function getWorkHoursAttribute()
    {
        if (!$this->work_minutes) return null;
        $minutes = $this->work_minutes;
        return floor($minutes / 60) . 'س ' . ($minutes % 60) . 'د';
    }

    public function getWorkMinutesAttribute()
    {
        if (!$this->check_in || !$this->check_out) return 0;
        $in = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->check_in);
        $out = Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->check_out);
        if ($out->lessThanOrEqualTo($in)) return 0;

        return (int) $in->diffInMinutes($out);
    }

    public function getStatusColorAttribute()
    {
        switch ($this->status) {
            case 'present': return 'success';
            case 'late':    return 'warning';
            case 'absent':  return 'danger';
            case 'leave':   return 'info';
            default:        return 'secondary';
        }
    }

    public function getStatusLabelAttribute()
    {
        switch ($this->status) {
            case 'present': return 'حاضر';
            case 'late':    return 'متأخر';
            case 'absent':  return 'غائب';
            case 'leave':   return 'إجازة';
            default:        return $this->status;
        }
    }
}
