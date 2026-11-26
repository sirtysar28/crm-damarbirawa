<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');
        $status = $request->get('status');

        $employees = Employee::withCount(['attendances', 'tasks'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('position', 'like', "%{$q}%")
                ->orWhere('department', 'like', "%{$q}%")))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'q' => $q,
            'status' => $status,
            'counts' => [
                'all' => Employee::count(),
                'active' => Employee::active()->count(),
                'leave' => Employee::where('status', 'leave')->count(),
                'resigned' => Employee::where('status', 'resigned')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('employees.form', [
            'employee' => new Employee(['join_date' => now(), 'status' => 'active']),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $employee = Employee::create($data);

        ActivityLog::log('create', 'employees', "Menambah karyawan: {$employee->name}");

        return redirect()->route('employees.show', $employee)->with('success', 'Karyawan berhasil ditambahkan.');
    }

    /** Detail + manajemen kinerja */
    public function show(Request $request, Employee $employee)
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $attendances = $employee->attendances()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderByDesc('date')
            ->limit(31)
            ->get();

        $tasks = $employee->tasks()->with('assignee')->latest()->limit(20)->get();

        return view('employees.show', [
            'employee' => $employee,
            'attendances' => $attendances,
            'tasks' => $tasks,
            'recap' => $employee->attendanceRecap($year, $month),
            'taskStats' => $employee->taskStats(),
            'score' => $employee->performanceScore(),
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function edit(Employee $employee)
    {
        return view('employees.form', [
            'employee' => $employee,
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validated($request, $employee));

        ActivityLog::log('update', 'employees', "Memperbarui data karyawan: {$employee->name}");

        return redirect()->route('employees.show', $employee)->with('success', 'Data karyawan diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        ActivityLog::log('delete', 'employees', "Menghapus karyawan: {$employee->name}");
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil dihapus.');
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'join_date' => ['nullable', 'date'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,leave,resigned'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);
    }
}
