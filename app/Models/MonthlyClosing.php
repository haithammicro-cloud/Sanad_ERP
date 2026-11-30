<?php

namespace App\Models;

use App\Traits\HasApproval;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyClosing extends Model
{
    use HasApproval, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'closed_at' => 'datetime',
        'reopened_at' => 'datetime',
        'approved_at' => 'datetime',
        'summary_data' => 'array',
    ];

    public function closedByUser()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reopenedByUser()
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public static function isMonthClosed(int $year, int $month): bool
    {
        return static::where('year', $year)
            ->where('month', $month)
            ->where('status', 'closed')
            ->exists();
    }

    public static function isDateClosed(string|Carbon $date): bool
    {
        $d = $date instanceof Carbon ? $date : Carbon::parse($date);

        return static::isMonthClosed($d->year, $d->month);
    }
}
