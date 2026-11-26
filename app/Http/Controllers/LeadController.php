<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');
        $status = $request->get('status');

        $leads = Lead::with('assignee')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('company', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->when($status && in_array($status, Lead::STATUSES), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('leads.index', compact('leads', 'q', 'status'));
    }

    public function create()
    {
        return view('leads.form', ['lead' => new Lead(), 'users' => User::active()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $lead = Lead::create($data);

        ActivityLog::log('create', 'leads', "Membuat lead: {$lead->name}");

        return redirect()->route('leads.index')->with('success', 'Lead berhasil ditambahkan.');
    }

    public function edit(Lead $lead)
    {
        return view('leads.form', ['lead' => $lead, 'users' => User::active()->orderBy('name')->get()]);
    }

    public function update(Request $request, Lead $lead)
    {
        $lead->update($this->validated($request));

        ActivityLog::log('update', 'leads', "Memperbarui lead: {$lead->name}");

        return redirect()->route('leads.index')->with('success', 'Lead berhasil diperbarui.');
    }

    public function destroy(Lead $lead)
    {
        ActivityLog::log('delete', 'leads', "Menghapus lead: {$lead->name}");
        $lead->delete();

        return redirect()->route('leads.index')->with('success', 'Lead berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'company' => ['nullable', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'source' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:' . implode(',', Lead::STATUSES)],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
    }
}
