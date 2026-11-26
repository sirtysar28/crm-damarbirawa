<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression: laporan harus render saat database SUDAH punya data
 * (meniru kondisi produksi crm.damarbirawa.com yang error 500).
 */
class ReportWithDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $client = Client::create(['company' => 'PT Contoh', 'status' => 'active']);

        Invoice::create([
            'number' => 'INV-2026-0001',
            'client_id' => $client->id,
            'invoice_date' => now()->subMonths(2)->toDateString(),
            'due_date' => now()->subMonth()->toDateString(),
            'subtotal' => 100_000_000,
            'total' => 111_000_000,
            'status' => 'paid',
            'created_by' => $this->admin->id,
        ]);

        Expense::create([
            'category' => 'Operasional',
            'amount' => 5_000_000,
            'expense_date' => now()->subMonths(2)->toDateString(),
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_all_report_pages_render_with_data(): void
    {
        foreach (['penjualan', 'pengeluaran', 'pendapatan', 'prospek', 'absensi'] as $type) {
            $this->actingAs($this->admin)
                ->get("/reports/{$type}")
                ->assertOk();
        }
    }
}
