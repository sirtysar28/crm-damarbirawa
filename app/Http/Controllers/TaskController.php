<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $q = $request->get('q');
        $status = $request->get('status');
        $priority = $request->get('priority');

        // Staff hanya melihat tugas miliknya; admin/pimpinan melihat semua
        $tasks = Task::with(['assignee', 'employee', 'creator'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('assigned_to', $user->id))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->orderByRaw("CASE WHEN status IN ('pending','on_progress') THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'pending' => Task::when(! $user->isAdmin(), fn ($q2) => $q2->where('assigned_to', $user->id))->where('status', 'pending')->count(),
            'on_progress' => Task::when(! $user->isAdmin(), fn ($q2) => $q2->where('assigned_to', $user->id))->where('status', 'on_progress')->count(),
            'completed' => Task::when(! $user->isAdmin(), fn ($q2) => $q2->where('assigned_to', $user->id))->where('status', 'completed')->count(),
            'overdue' => Task::when(! $user->isAdmin(), fn ($q2) => $q2->where('assigned_to', $user->id))
                ->whereIn('status', ['pending', 'on_progress'])
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];

        return view('tasks.index', compact('tasks', 'stats', 'q', 'status', 'priority'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        return view('tasks.form', [
            'task' => new Task(['due_date' => now()->addDays(3)]),
            'users' => User::orderBy('name')->get(),
            'employees' => Employee::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $data = $this->validated($request);
        $data['assigned_by'] = auth()->id();
        $task = Task::create($data);

        ActivityLog::log('create', 'tasks', "Memberi tugas \"{$task->title}\" kepada {$task->assignee?->name}");

        return redirect()->route('tasks.index')->with('success', 'Tugas berhasil diberikan.');
    }

    public function show(Task $task)
    {
        $this->authorizeView($task);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task)
    {
        $this->authorizeAdmin();

        return view('tasks.form', [
            'task' => $task,
            'users' => User::orderBy('name')->get(),
            'employees' => Employee::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Task $task)
    {
        $this->authorizeAdmin();
        $task->update($this->validated($request));

        ActivityLog::log('update', 'tasks', "Memperbarui tugas \"{$task->title}\"");

        return redirect()->route('tasks.index')->with('success', 'Tugas berhasil diperbarui.');
    }

    /** Pegawai memperbarui progres/status tugasnya sendiri */
    public function updateStatus(Request $request, Task $task)
    {
        $user = auth()->user();

        abort_unless($user->isAdmin() || $task->assigned_to === $user->id, 403, 'Tugas ini bukan milik Anda.');

        $data = $request->validate([
            'status' => ['required', 'in:pending,on_progress,completed,cancelled'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $task->status = $data['status'];
        if (isset($data['progress'])) {
            $task->progress = (int) $data['progress'];
        }

        // Otomatis: selesai → progress 100%; dikerjakan → minimal 1%
        if ($task->status === 'completed') {
            $task->progress = 100;
            $task->completed_at = $task->completed_at ?? now();
        } else {
            $task->completed_at = null;
            if ($task->status === 'on_progress' && $task->progress === 0) {
                $task->progress = max(1, $task->progress);
            }
            if ($task->progress === 100 && $task->status !== 'completed') {
                $task->status = 'completed';
                $task->completed_at = now();
            }
        }

        $task->save();

        ActivityLog::log('update', 'tasks', "Status tugas \"{$task->title}\" → {$task->statusLabel()}");

        return back()->with('success', 'Status tugas diperbarui.');
    }

    public function destroy(Task $task)
    {
        $this->authorizeAdmin();

        ActivityLog::log('delete', 'tasks', "Menghapus tugas \"{$task->title}\"");
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Tugas berhasil dihapus.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya pimpinan (admin) yang dapat memberi & mengelola tugas.');
    }

    private function authorizeView(Task $task): void
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || $task->assigned_to === $user->id, 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:pending,on_progress,completed,cancelled'],
            'progress' => ['nullable', 'integer', 'between:0,100'],
        ]);
    }
}
