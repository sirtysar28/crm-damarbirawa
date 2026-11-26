<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    private const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** Filter periode bersama (bulan + tahun) dari query string */
    private function period(Request $request): array
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $month = ($month >= 1 && $month <= 12) ? $month : now()->month;
        $year = ($year >= 2000 && $year <= 2100) ? $year : now()->year;

        return [$month, $year];
    }

    private function years(): Collection
    {
        // min() mengembalikan string 'YYYY-MM-DD' mentah dari DB (bukan Carbon),
        // jadi ambil 4 digit awal — kompatibel MySQL/SQLite/datetime lengkap.
        $minInvoice = Invoice::min('invoice_date');
        $minExpense = Expense::min('expense_date');

        $years = collect([
            $minInvoice ? (int) substr($minInvoice, 0, 4) : null,
            $minExpense ? (int) substr($minExpense, 0, 4) : null,
            now()->year,
        ])->filter()->unique()->sort()->values();

        return $years->isNotEmpty() ? $years : collect([now()->year]);
    }

    private function periodLabel(int $month, int $year): string
    {
        return now()->setDate($year, $month, 1)->translatedFormat('F Y');
    }

    // ============================================================
    // LAPORAN PENJUALAN (invoice)
    // ============================================================
    public function penjualan(Request $request)
    {
        [$month, $year] = $this->period($request);
        $status = $request->input('status', '');

        $invoices = Invoice::with('client')
            ->whereYear('invoice_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('invoice_date', $month))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('invoice_date')
            ->get();

        $totals = [
            'count' => $invoices->count(),
            'subtotal' => (float) $invoices->sum('subtotal'),
            'tax' => (float) $invoices->sum('tax_amount'),
            'discount' => (float) $invoices->sum('discount'),
            'total' => (float) $invoices->sum('total'),
            'paid' => (float) $invoices->whereIn('status', ['paid', 'partial'])->sum('total'),
            'unpaid' => (float) $invoices->whereIn('status', ['sent', 'partial', 'overdue'])->sum('total'),
        ];

        $byStatus = $invoices->groupBy('status')->map(fn ($g) => [
            'count' => $g->count(),
            'total' => (float) $g->sum('total'),
        ]);

        $byClient = (clone $invoices)->groupBy('client_id')
            ->map(fn ($g) => [
                'client' => $g->first()->client?->company ?? '—',
                'count' => $g->count(),
                'total' => (float) $g->sum('total'),
            ])
            ->sortByDesc('total')
            ->take(10)
            ->values();


        return view('reports.penjualan', [
            'invoices' => $invoices,
            'totals' => $totals,
            'byStatus' => $byStatus,
            'byClient' => $byClient,
            'month' => $month,
            'year' => $year,
            'years' => $this->years(),
            'status' => $status,
            'periodLabel' => $this->periodLabel($month, $year),
        ]);
    }

    // ============================================================
    // LAPORAN PENGELUARAN
    // ============================================================
    public function pengeluaran(Request $request)
    {
        [$month, $year] = $this->period($request);

        $expenses = Expense::with('client')
            ->whereYear('expense_date', $year)
            ->when($month, fn ($q) => $q->whereMonth('expense_date', $month))
            ->orderBy('expense_date')
            ->get();

        $byCategory = $expenses->groupBy('category')
            ->map(fn ($g) => [
                'category' => $g->first()->category,
                'count' => $g->count(),
                'total' => (float) $g->sum('amount'),
            ])
            ->sortByDesc('total')
            ->values();

        $total = (float) $expenses->sum('amount');
        $biggest = $byCategory->first();


        return view('reports.pengeluaran', [
            'expenses' => $expenses,
            'byCategory' => $byCategory,
            'total' => $total,
            'avg' => $expenses->count() ? $total / $expenses->count() : 0,
            'biggest' => $biggest,
            'month' => $month,
            'year' => $year,
            'years' => $this->years(),
            'periodLabel' => $this->periodLabel($month, $year),
        ]);
    }

    // ============================================================
    // LAPORAN PENGELUARAN vs PENDAPATAN
    // ============================================================
    public function pendapatan(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $year = ($year >= 2000 && $year <= 2100) ? $year : now()->year;

        $revenueByMonth = Invoice::whereIn('status', ['paid', 'partial'])
            ->whereYear('invoice_date', $year)
            ->get(['invoice_date', 'total'])
            ->groupBy(fn ($r) => (int) $r->invoice_date->format('n'))
            ->map(fn ($g) => (float) $g->sum('total'));

        $expenseByMonth = Expense::whereYear('expense_date', $year)
            ->get(['expense_date', 'amount'])
            ->groupBy(fn ($r) => (int) $r->expense_date->format('n'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $months = collect(range(1, 12))->map(fn ($m) => [
            'label' => self::MONTH_LABELS[$m - 1],
            'revenue' => $revenueByMonth[$m] ?? 0,
            'expense' => $expenseByMonth[$m] ?? 0,
            'profit' => ($revenueByMonth[$m] ?? 0) - ($expenseByMonth[$m] ?? 0),
        ]);

        $totalRevenue = (float) $months->sum('revenue');
        $totalExpense = (float) $months->sum('expense');
        $profit = $totalRevenue - $totalExpense;


        return view('reports.pendapatan', [
            'months' => $months,
            'totalRevenue' => $totalRevenue,
            'totalExpense' => $totalExpense,
            'profit' => $profit,
            'margin' => $totalRevenue > 0 ? round(($profit / $totalRevenue) * 100, 1) : 0,
            'bestMonth' => $months->sortByDesc('profit')->first(),
            'year' => $year,
            'years' => $this->years(),
        ]);
    }

    // ============================================================
    // LAPORAN PROSPEK (leads)
    // ============================================================
    public function prospek(Request $request)
    {
        [$month, $year] = $this->period($request);

        $leads = Lead::with('assignee')
            ->whereYear('created_at', $year)
            ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
            ->orderBy('created_at')
            ->get();

        $byStatus = collect(Lead::STATUSES)->mapWithKeys(function ($status) use ($leads) {
            $g = $leads->where('status', $status);

            return [$status => [
                'count' => $g->count(),
                'value' => (float) $g->sum('estimated_value'),
            ]];
        });

        $bySource = $leads->groupBy(fn ($l) => $l->source ?: 'Lainnya')
            ->map(fn ($g) => [
                'source' => $g->first()->source ?: 'Lainnya',
                'count' => $g->count(),
                'value' => (float) $g->sum('estimated_value'),
            ])
            ->sortByDesc('count')
            ->values();

        $byAssignee = $leads->groupBy(fn ($l) => $l->assigned_to ?? 0)
            ->map(fn ($g) => [
                'name' => $g->first()->assignee?->name ?? 'Belum ditugaskan',
                'count' => $g->count(),
                'won' => $g->where('status', 'won')->count(),
                'value' => (float) $g->sum('estimated_value'),
            ])
            ->sortByDesc('count')
            ->values();

        $total = $leads->count();
        $won = (int) $byStatus['won']['count'];
        $lost = (int) $byStatus['lost']['count'];


        return view('reports.prospek', [
            'leads' => $leads,
            'byStatus' => $byStatus,
            'bySource' => $bySource,
            'byAssignee' => $byAssignee,
            'total' => $total,
            'won' => $won,
            'lost' => $lost,
            'conversion' => $total > 0 ? round(($won / $total) * 100, 1) : 0,
            'pipelineValue' => (float) $leads->whereIn('status', ['new', 'contacted', 'qualified', 'proposal'])->sum('estimated_value'),
            'month' => $month,
            'year' => $year,
            'years' => $this->years(),
            'periodLabel' => $this->periodLabel($month, $year),
        ]);
    }

    // ============================================================
    // LAPORAN RINGKASAN ABSENSI
    // ============================================================
    public function absensi(Request $request)
    {
        [$month, $year] = $this->period($request);

        $employees = Employee::orderBy('name')->get();

        $attendances = Attendance::with('employee')
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get();

        // Rekap per karyawan
        $recap = $employees->map(function (Employee $employee) use ($attendances) {
            $rows = $attendances->where('employee_id', $employee->id);
            $counts = collect(Attendance::STATUSES)->mapWithKeys(
                fn ($s) => [$s => $rows->where('status', $s)->count()]
            )->all();

            $total = $rows->count();
            $present = $counts['present'] + $counts['late'];

            return [
                'employee' => $employee,
                'present' => $counts['present'],
                'late' => $counts['late'],
                'permit' => $counts['permit'],
                'sick' => $counts['sick'],
                'leave' => $counts['leave'],
                'absent' => $counts['absent'],
                'total' => $total,
                'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            ];
        });

        // Rekap harian untuk tren
        $daysInMonth = now()->setDate($year, $month, 1)->daysInMonth;
        $daily = collect(range(1, $daysInMonth))->map(function ($d) use ($attendances) {
            $rows = $attendances->filter(fn ($a) => (int) $a->date->format('j') === $d);

            return [
                'day' => $d,
                'present' => $rows->where('status', 'present')->count() + $rows->where('status', 'late')->count(),
                'absent' => $rows->whereIn('status', ['permit', 'sick', 'leave', 'absent'])->count(),
            ];
        });


        return view('reports.absensi', [
            'recap' => $recap,
            'daily' => $daily,
            'totals' => [
                'employees' => $employees->count(),
                'records' => $attendances->count(),
                'present' => $attendances->whereIn('status', ['present', 'late'])->count(),
                'absent' => $attendances->whereIn('status', ['permit', 'sick', 'leave', 'absent'])->count(),
                'rate' => $attendances->count() > 0
                    ? round(($attendances->whereIn('status', ['present', 'late'])->count() / $attendances->count()) * 100, 1)
                    : 0,
            ],
            'month' => $month,
            'year' => $year,
            'years' => $this->years(),
            'periodLabel' => $this->periodLabel($month, $year),
        ]);
    }
}
