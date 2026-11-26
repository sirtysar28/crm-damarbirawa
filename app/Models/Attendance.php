<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const STATUSES = ['present', 'late', 'permit', 'sick', 'leave', 'absent'];

    public const STATUS_LABELS = [
        'present' => 'Hadir',
        'late' => 'Terlambat',
        'permit' => 'Izin',
        'sick' => 'Sakit',
        'leave' => 'Cuti',
        'absent' => 'Tanpa Keterangan',
    ];

    protected $fillable = [
        'employee_id', 'date', 'check_in', 'check_out', 'status', 'notes', 'created_by',
    ];

    protected $casts = ['date' => 'date'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    /** Warna badge per status absensi */
    public static function statusColor(string $status): string
    {
        return match ($status) {
            'present' => 'bg-emerald-100 text-emerald-700',
            'late' => 'bg-amber-100 text-amber-700',
            'permit' => 'bg-sky-100 text-sky-700',
            'sick' => 'bg-violet-100 text-violet-700',
            'leave' => 'bg-cyan-100 text-cyan-700',
            'absent' => 'bg-rose-100 text-rose-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
