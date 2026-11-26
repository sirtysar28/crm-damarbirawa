<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $status = $request->get('status');

        $attendances = Attendance::with('employee')
            ->when($date, fn ($query) => $query->where('date', $date))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('date')
            ->orderBy('employee_id')
            ->paginate(15)
            ->withQueryString();

        return view('attendances.index', [
            'attendances' => $attendances,
            'date' => $date,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('attendances.form', [
            'attendance' => new Attendance(['date' => now()->toDateString(), 'status' => 'present']),
            'employees' => Employee::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();

        // Satu record per karyawan per tanggal (whereDate agar kompatibel
        // lintas driver — SQLite menyimpan date sebagai datetime penuh)
        $existing = Attendance::where('employee_id', $data['employee_id'])
            ->whereDate('date', $data['date'])
            ->first();

        if ($existing) {
            return back()->withErrors(['employee_id' => 'Absensi karyawan ini pada tanggal tersebut sudah ada — edit data yang lama.']);
        }

        $attendance = Attendance::create($data);

        ActivityLog::log('create', 'attendances', "Mencatat absensi {$attendance->employee?->name} ({$attendance->statusLabel()})");

        return redirect()->route('attendances.index', ['date' => $attendance->date->format('Y-m-d')])
            ->with('success', 'Absensi berhasil dicatat.');
    }

    public function edit(Attendance $attendance)
    {
        return view('attendances.form', [
            'attendance' => $attendance,
            'employees' => Employee::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $attendance->update($this->validated($request));

        ActivityLog::log('update', 'attendances', "Memperbarui absensi {$attendance->employee?->name}");

        return redirect()->route('attendances.index', ['date' => $attendance->date->format('Y-m-d')])
            ->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance)
    {
        ActivityLog::log('delete', 'attendances', "Menghapus absensi {$attendance->employee?->name}");
        $attendance->delete();

        return back()->with('success', 'Absensi berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'status' => ['required', 'in:present,late,permit,sick,leave,absent'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
