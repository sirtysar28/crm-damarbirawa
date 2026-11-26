<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /** Log aktivitas seluruh pengguna aplikasi — khusus admin */
    public function index(Request $request)
    {
        $q = $request->get('q');
        $module = $request->get('module');
        $user = $request->get('user');
        $date = $request->get('date');

        $logs = ActivityLog::with('user')
            ->when($module, fn ($query) => $query->where('module', $module))
            ->when($user, fn ($query) => $query->where('user_id', $user))
            ->when($date, fn ($query) => $query->whereDate('created_at', $date))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('description', 'like', "%{$q}%")
                ->orWhere('action', 'like', "%{$q}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $modules = ActivityLog::distinct()->orderBy('module')->pluck('module')->filter();
        $users = User::orderBy('name')->get();

        return view('activity-logs.index', compact('logs', 'modules', 'users', 'q', 'module', 'user', 'date'));
    }
}
