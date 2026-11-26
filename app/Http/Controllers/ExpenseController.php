<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');

        $expenses = Expense::with('client')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('category', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->latest('expense_date')
            ->paginate(10)
            ->withQueryString();

        return view('expenses.index', compact('expenses', 'q'));
    }

    public function create()
    {
        return view('expenses.form', [
            'expense' => new Expense(['expense_date' => now()->toDateString()]),
            'clients' => Client::orderBy('company')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $expense = Expense::create($data);

        ActivityLog::log('create', 'expenses', "Membuat pengeluaran: {$expense->category}");

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', ['expense' => $expense, 'clients' => Client::orderBy('company')->get()]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        ActivityLog::log('update', 'expenses', "Memperbarui pengeluaran: {$expense->category}");

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense)
    {
        ActivityLog::log('delete', 'expenses', "Menghapus pengeluaran: {$expense->category}");
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'client_id' => ['nullable', 'exists:clients,id'],
        ]);
    }
}
