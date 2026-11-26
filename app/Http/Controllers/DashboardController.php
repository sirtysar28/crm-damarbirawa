<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $year = now()->year;

        $stats = [
            'clients' => Client::count(),
            'leads' => Lead::count(),
            'leads_won' => Lead::where('status', 'won')->count(),
            'invoices' => Invoice::count(),
            'revenue' => (float) Invoice::whereIn('status', ['paid', 'partial'])->sum('total'),
            'outstanding' => (float) Invoice::whereIn('status', ['sent', 'partial', 'overdue'])->sum('total'),
            'expenses' => (float) Expense::whereYear('expense_date', $year)->sum('amount'),
        ];

        // Monthly revenue vs expenses (bar chart) — agregasi di PHP agar
        // kompatibel lintas database driver (MySQL / SQLite / Postgres)
        $revenueRows = Invoice::query()
            ->whereIn('status', ['paid', 'partial'])
            ->whereYear('invoice_date', $year)
            ->get(['invoice_date', 'total']);

        $expenseRows = Expense::query()
            ->whereYear('expense_date', $year)
            ->get(['expense_date', 'amount']);

        $revenueByMonth = $revenueRows->groupBy(fn ($r) => (int) $r->invoice_date->format('n'))
            ->map(fn ($g) => (float) $g->sum('total'));
        $expenseByMonth = $expenseRows->groupBy(fn ($r) => (int) $r->expense_date->format('n'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $months = collect(range(1, 12))->map(fn ($m) => [
            'label' => $labels[$m - 1],
            'revenue' => $revenueByMonth[$m] ?? 0,
            'expense' => $expenseByMonth[$m] ?? 0,
        ]);

        // Venn data: Leads vs Clients vs Paid invoices overlap analysis
        $clientIdsWithLeads = Lead::whereNotNull('email')
            ->where('status', 'won')
            ->pluck('email')
            ->map(fn ($e) => strtolower($e))
            ->unique();

        $clientEmails = Client::whereNotNull('email')->pluck('email')->map(fn ($e) => strtolower($e));

        $venn = [
            'leads' => max(1, Lead::count()),
            'clients' => max(1, Client::count()),
            'paid' => max(1, Invoice::where('status', 'paid')->count()),
            'leads_clients' => $clientIdsWithLeads->intersect($clientEmails)->count(),
        ];

        // Recent activity + status distribution
        $recentInvoices = Invoice::with('client')->latest()->limit(6)->get();
        $leadStatusDist = Lead::select('status', DB::raw('count(*) c'))->groupBy('status')->pluck('c', 'status');

        return view('dashboard', compact('stats', 'months', 'venn', 'recentInvoices', 'leadStatusDist'));
    }
}
