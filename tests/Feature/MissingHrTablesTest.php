<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Simulasi server produksi yang belum menjalankan migrasi HR —
 * aplikasi tetap jalan, sidebar tidak melempar 500.
 */
class MissingHrTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_still_renders_when_hr_tables_missing(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Drop tabel HR seolah-olah migrasi belum dijalankan di server
        Schema::drop('tasks');
        Schema::drop('attendances');
        Schema::drop('employees');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk();
    }
}
