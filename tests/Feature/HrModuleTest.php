<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Pimpinan',
            'email' => 'boss@example.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->staff = User::create([
            'name' => 'Pegawai',
            'email' => 'staff@example.com',
            'password' => 'Password123',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    // ---------- Laporan ----------

    public function test_all_report_pages_render(): void
    {
        foreach (['penjualan', 'pengeluaran', 'pendapatan', 'prospek', 'absensi'] as $type) {
            $this->actingAs($this->admin)
                ->get("/reports/{$type}")
                ->assertOk();
        }
    }

    // ---------- Tugas ----------

    public function test_admin_can_create_task_for_staff(): void
    {
        $this->actingAs($this->admin)
            ->post('/tasks', [
                'title' => 'Susun RAB proyek A',
                'description' => 'Detail instruksi',
                'assigned_to' => $this->staff->id,
                'priority' => 'high',
                'status' => 'pending',
                'due_date' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'title' => 'Susun RAB proyek A',
            'assigned_to' => $this->staff->id,
            'assigned_by' => $this->admin->id,
        ]);
    }

    public function test_staff_cannot_create_task(): void
    {
        $this->actingAs($this->staff)
            ->post('/tasks', [
                'title' => 'Tugas sendiri',
                'priority' => 'low',
                'status' => 'pending',
            ])
            ->assertForbidden();
    }

    public function test_staff_only_sees_own_tasks(): void
    {
        $own = Task::create([
            'title' => 'Tugas milik saya',
            'assigned_to' => $this->staff->id,
            'assigned_by' => $this->admin->id,
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        Task::create([
            'title' => 'Tugas orang lain',
            'assigned_to' => $this->admin->id,
            'assigned_by' => $this->admin->id,
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->staff)->get('/tasks')->assertOk();

        $response->assertSee('Tugas milik saya');
        $response->assertDontSee('Tugas orang lain');
    }

    public function test_staff_can_complete_own_task(): void
    {
        $task = Task::create([
            'title' => 'Kerjakan laporan',
            'assigned_to' => $this->staff->id,
            'assigned_by' => $this->admin->id,
            'priority' => 'urgent',
            'status' => 'on_progress',
            'progress' => 50,
        ]);

        $this->actingAs($this->staff)
            ->post("/tasks/{$task->id}/status", ['status' => 'completed'])
            ->assertRedirect();

        $task->refresh();

        $this->assertSame('completed', $task->status);
        $this->assertSame(100, $task->progress);
        $this->assertNotNull($task->completed_at);
    }

    // ---------- Karyawan ----------

    public function test_admin_can_manage_employees(): void
    {
        $this->actingAs($this->admin)
            ->post('/employees', [
                'name' => 'Rina Marlina',
                'position' => 'Admin & Finance',
                'department' => 'Finansial',
                'status' => 'active',
                'join_date' => now()->toDateString(),
                'base_salary' => 7200000,
            ])
            ->assertRedirect();

        $employee = Employee::where('name', 'Rina Marlina')->first();
        $this->assertNotNull($employee);

        // Halaman kinerja
        $this->actingAs($this->admin)
            ->get("/employees/{$employee->id}")
            ->assertOk()
            ->assertSee('Skor Kinerja');
    }

    public function test_employee_performance_score(): void
    {
        $employee = Employee::create([
            'name' => 'Budi',
            'position' => 'Drafter',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => now()->toDateString(),
            'status' => 'present',
            'check_in' => '07:45',
            'created_by' => $this->admin->id,
        ]);

        Task::create([
            'title' => 'Tugas A',
            'employee_id' => $employee->id,
            'assigned_by' => $this->admin->id,
            'priority' => 'low',
            'status' => 'completed',
            'progress' => 100,
        ]);

        // Kehadiran 100% (50) + tugas 100% (50) = 100
        $this->assertSame(100.0, $employee->performanceScore());
    }

    // ---------- Absensi ----------

    public function test_duplicate_daily_attendance_rejected(): void
    {
        $employee = Employee::create(['name' => 'Agus', 'status' => 'active']);

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => now()->toDateString(),
            'status' => 'present',
        ]);

        $this->actingAs($this->admin)
            ->post('/attendances', [
                'employee_id' => $employee->id,
                'date' => now()->toDateString(),
                'status' => 'late',
            ])
            ->assertSessionHasErrors('employee_id');
    }

    // ---------- Kalender & Log Aktivitas ----------

    public function test_calendar_page_renders(): void
    {
        $this->actingAs($this->admin)
            ->get('/kalender')
            ->assertOk()
            ->assertSee('Kalender Aktivitas');
    }

    public function test_activity_log_admin_only(): void
    {
        $this->actingAs($this->staff)
            ->get('/activity-logs')
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get('/activity-logs')
            ->assertOk();
    }

    // ---------- Tanda tangan digital ----------

    public function test_signature_upload_and_removal(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->actingAs($this->admin)
            ->from('/settings')
            ->post('/settings', [
                'section' => 'signature',
                'signature' => \Illuminate\Http\UploadedFile::fake()->image('ttd.png', 300, 120),
                'signature_name' => 'Hendro Permana',
                'signature_title' => 'Direktur',
            ])
            ->assertRedirect('/settings');

        $path = \App\Models\Setting::get('signature_path');
        $this->assertNotNull($path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        $this->assertSame('Hendro Permana', \App\Models\Setting::get('signature_name'));

        // Hapus
        $this->actingAs($this->admin)
            ->from('/settings')
            ->post('/settings', [
                'section' => 'signature',
                'signature_remove' => '1',
            ])
            ->assertRedirect('/settings');

        $this->assertSame('', \App\Models\Setting::get('signature_path'));
    }
}
