<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Penawaran;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /**
     * Kalender aktivitas aplikasi — tagihan jatuh tempo (invoice),
     * tenggat tugas, tanggal penawaran, dan pengeluaran besar
     * dalam tampilan bulanan.
     */
    public function index(Request $request)
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $month = ($month >= 1 && $month <= 12) ? $month : now()->month;
        $year = ($year >= 2000 && $year <= 2100) ? $year : now()->year;

        $start = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $end = $start->endOfMonth()->endOfDay();

        // --- Kumpulkan event ---
        $events = collect();

        // Tagihan (invoice jatuh tempo — yang belum lunas disorot)
        Invoice::whereBetween('due_date', [$start, $end])
            ->with('client')
            ->get()
            ->each(fn (Invoice $inv) => $events->push([
                'date' => $inv->due_date->format('Y-m-d'),
                'type' => 'invoice',
                'label' => "Tagihan {$inv->number}",
                'detail' => $inv->client?->company ?? '—',
                'amount' => (float) $inv->total,
                'paid' => in_array($inv->status, ['paid', 'cancelled']),
                'url' => route('invoices.print', $inv),
            ]));

        // Tenggat tugas
        Task::whereBetween('due_date', [$start, $end])
            ->with('assignee')
            ->get()
            ->each(fn (Task $task) => $events->push([
                'date' => $task->due_date->format('Y-m-d'),
                'type' => 'task',
                'label' => $task->title,
                'detail' => $task->assignee?->name ?? '—',
                'amount' => null,
                'paid' => $task->status === 'completed',
                'url' => route('tasks.show', $task),
            ]));

        // Tanggal penawaran dikirim
        Penawaran::whereBetween('date', [$start, $end])
            ->with('client')
            ->get()
            ->each(fn (Penawaran $p) => $events->push([
                'date' => $p->date->format('Y-m-d'),
                'type' => 'penawaran',
                'label' => "Penawaran {$p->number}",
                'detail' => $p->client?->company ?? '—',
                'amount' => (float) $p->grand_total,
                'paid' => $p->status === 'won',
                'url' => route('penawarans.print', $p),
            ]));

        // Pengeluaran
        Expense::whereBetween('expense_date', [$start, $end])
            ->get()
            ->each(fn (Expense $e) => $events->push([
                'date' => $e->expense_date->format('Y-m-d'),
                'type' => 'expense',
                'label' => $e->category,
                'detail' => $e->description,
                'amount' => (float) $e->amount,
                'paid' => true,
                'url' => route('expenses.edit', $e),
            ]));

        // --- Susun grid kalender (minggu mulai Senin) ---
        $firstDay = $start;
        $leading = ($firstDay->dayOfWeekIso - 1); // 0..6
        $daysInMonth = $start->daysInMonth;

        $grid = [];
        $cell = $firstDay->subDays($leading);
        $totalCells = ceil(($leading + $daysInMonth) / 7) * 7;

        for ($i = 0; $i < $totalCells; $i++, $cell = $cell->addDay()) {
            $grid[] = [
                'date' => $cell->format('Y-m-d'),
                'day' => $cell->day,
                'inMonth' => $cell->format('Y-m') === $start->format('Y-m'),
                'isToday' => $cell->isToday(),
                'events' => $events->where('date', $cell->format('Y-m-d'))->values(),
            ];
        }

        return view('calendar.index', [
            'grid' => $grid,
            'month' => $month,
            'year' => $year,
            'periodLabel' => $start->translatedFormat('F Y'),
            'counts' => [
                'invoice' => $events->where('type', 'invoice')->count(),
                'task' => $events->where('type', 'task')->count(),
                'penawaran' => $events->where('type', 'penawaran')->count(),
                'expense' => $events->where('type', 'expense')->count(),
            ],
        ]);
    }
}
