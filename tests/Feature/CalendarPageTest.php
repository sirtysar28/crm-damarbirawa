<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->client = Client::create(['company' => 'RSUD Test', 'city' => 'Jakarta']);
    }

    public function test_link_kalender_invoice_dan_penawaran_tidak_error_500(): void
    {
        $inv = \App\Models\Invoice::create([
            'number' => 'INV-CAL-001',
            'client_id' => $this->client->id,
            'invoice_date' => now(),
            'due_date' => now()->addDays(7),
            'total' => 5000000,
            'status' => 'sent',
            'created_by' => $this->admin->id,
        ]);
        $p = \App\Models\Penawaran::create([
            'number' => '099.DBK.PNW.SLF.XI.2026_CAL',
            'doc_type_code' => 'SLF',
            'client_id' => $this->client->id,
            'date' => now(),
            'perihal' => 'Penawaran Kalender',
            'work_title' => 'Pekerjaan Kalender',
            'status' => 'sent',
        ]);

        // URL show redirect ke halaman cetak (bukan 500 method undefined)
        $this->actingAs($this->admin)->get("/invoices/{$inv->id}")
            ->assertRedirect("/invoices/{$inv->id}/print");
        $this->actingAs($this->admin)->get("/penawarans/{$p->id}")
            ->assertRedirect("/penawarans/{$p->id}/print");

        // Target redirect benar-benar render
        $this->actingAs($this->admin)->get("/invoices/{$inv->id}/print")->assertOk();
        $this->actingAs($this->admin)->get("/penawarans/{$p->id}/print")->assertOk();

        // Kalender bulan ini memuat event & url yang valid
        $this->actingAs($this->admin)->get('/kalender')->assertOk();
    }
}
