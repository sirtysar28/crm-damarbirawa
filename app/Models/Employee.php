<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active', 'leave', 'resigned'];

    public const STATUS_LABELS = [
        'active' => 'Aktif',
        'leave' => 'Cuti',
        'resigned' => 'Resign',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'position', 'department', 'join_date',
        'base_salary', 'status', 'address', 'notes', 'user_id', 'created_by',
    ];

    protected $casts = [
        'join_date' => 'date',
        'base_salary' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    /** Rekap absensi bulan tertentu — dipakai laporan & halaman kinerja */
    public function attendanceRecap(?int $year = null, ?int $month = null): array
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;

        $rows = $this->attendances()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get(['status']);

        $recap = ['present' => 0, 'late' => 0, 'permit' => 0, 'sick' => 0, 'leave' => 0, 'absent' => 0];
        foreach ($rows as $r) {
            if (array_key_exists($r->status, $recap)) {
                $recap[$r->status]++;
            }
        }
        $recap['total'] = array_sum($recap);

        return $recap;
    }

    /** Persentase kehadiran bulan berjalan (present + late dihitung hadir) */
    public function attendanceRate(?int $year = null, ?int $month = null): float
    {
        $recap = $this->attendanceRecap($year, $month);
        if ($recap['total'] === 0) {
            return 0.0;
        }

        return round((($recap['present'] + $recap['late']) / $recap['total']) * 100, 1);
    }

    /** Statistik penyelesaian tugas */
    public function taskStats(): array
    {
        return [
            'total' => $this->tasks()->count(),
            'completed' => $this->tasks()->where('status', 'completed')->count(),
            'ongoing' => $this->tasks()->whereIn('status', ['pending', 'on_progress'])->count(),
            'overdue' => $this->tasks()
                ->whereIn('status', ['pending', 'on_progress'])
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];
    }

    /** Skor kinerja sederhana: kehadiran 50% + penyelesaian tugas 50% */
    public function performanceScore(): float
    {
        $attendance = $this->attendanceRate();

        $taskStats = $this->taskStats();
        $taskRate = $taskStats['total'] > 0
            ? ($taskStats['completed'] / $taskStats['total']) * 100
            : 0.0;

        return round(($attendance * 0.5) + ($taskRate * 0.5), 1);
    }
}
