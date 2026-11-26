<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Default settings (identitas resmi dari arsip DBK) ----------
        $defaults = [
            'company_name' => 'PT. DAMAR BIRAWA KARYA',
            'company_tagline' => 'DESIGN AND PERMIT CONSULTING',
            'company_email' => 'damarbirawakarya@gmail.com',
            'company_phone' => '0812-1928-7585',
            'company_address' => 'JL. Kavling Keuangan Raya, RT.005/001, Kel. Kedaung, Kec. Pamulang, Tangerang Selatan',
            'company_city' => 'Tangerang',
            'company_website' => '',
            'director_name' => 'Hendro Permana',
            'bank_name' => 'BCA',
            'bank_account' => '5040605454',
            'bank_holder' => 'PT. DAMAR BIRAWA KARYA',
            'otp_enabled' => '0', // OTP dinonaktifkan dulu — aktifkan dari Pengaturan Admin
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_encryption' => 'tls',
            'smtp_from_address' => 'noreply@damarbirawakarya.com',
        ];
        foreach ($defaults as $key => $value) {
            Setting::set($key, $value);
        }

        // ---------- Admin user ----------
        $admin = User::updateOrCreate(
            ['email' => 'admin@damarbirawa.com'],
            [
                'name' => 'Administrator',
                'password' => 'Admin123!', // hashed by cast
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@damarbirawa.com'],
            [
                'name' => 'Budi Santoso',
                'password' => 'Staff123!',
                'role' => 'staff',
                'is_active' => true,
            ]
        );

        // ---------- Demo clients ----------
        if (Client::count() === 0) {
            $companies = [
                ['PT Maju Bersama', 'Andi Wijaya', 'andi@majubersama.co.id', '021-555-0101', 'Jakarta'],
                ['CV Sinar Abadi', 'Siti Rahma', 'siti@sinarabadi.id', '021-555-0102', 'Bandung'],
                ['PT Cipta Karya', 'Dedi Kurniawan', 'dedi@ciptakarya.com', '021-555-0103', 'Surabaya'],
                ['PT Global Niaga', 'Maya Putri', 'maya@globalniaga.co', '021-555-0104', 'Jakarta'],
                ['CV Berkah Jaya', 'Rizky Pratama', 'rizky@berkahjaya.id', '021-555-0105', 'Semarang'],
                ['PT Nusantara Tech', 'Lina Halim', 'lina@nusantaratech.io', '021-555-0106', 'Tangerang'],
            ];
            foreach ($companies as $c) {
                Client::create([
                    'company' => $c[0],
                    'contact_person' => $c[1],
                    'email' => $c[2],
                    'phone' => $c[3],
                    'city' => $c[4],
                    'country' => 'Indonesia',
                    'status' => 'active',
                    'created_by' => $admin->id,
                ]);
            }
        }

        // ---------- Demo leads ----------
        if (Lead::count() === 0) {
            $leads = [
                ['Agus Salim', 'Toko Agus Jaya', 'agus@tokojaya.id', 'Website', 'new', 15_000_000],
                ['Dewi Lestari', 'PT Dewi Sejahtera', 'dewi@dewisejahtera.co', 'Referral', 'contacted', 45_000_000],
                ['Hendra Gunawan', 'CV Hendra Mandiri', 'hendra@hendramandiri.id', 'Iklan', 'qualified', 120_000_000],
                ['Ratna Sari', 'PT Ratna Perkasa', 'ratna@ratnaperkasa.com', 'Pameran', 'proposal', 250_000_000],
                ['Tono Sutrisno', 'UD Tono Makmur', 'tono@tonomakmur.id', 'Website', 'won', 80_000_000],
                ['Wulan Anggraini', 'PT Wulan Sukses', 'wulan@wulansukses.co', 'Media Sosial', 'lost', 30_000_000],
                ['Fajar Nugroho', 'CV Fajar Baru', 'fajar@fajarbaru.id', 'Referral', 'won', 95_000_000],
                ['Indah Permata', 'PT Indah Cemerlang', 'indah@indahcemerlang.com', 'Website', 'contacted', 60_000_000],
            ];
            foreach ($leads as $l) {
                Lead::create([
                    'name' => $l[0], 'company' => $l[1], 'email' => $l[2], 'source' => $l[3],
                    'status' => $l[4], 'estimated_value' => $l[5],
                    'assigned_to' => $staff->id, 'created_by' => $admin->id,
                ]);
            }
        }

        // ---------- Demo invoices ----------
        if (Invoice::count() === 0) {
            $clients = Client::all();
            $itemsPool = [
                ['Jasa Konsultasi Manajemen', 2, 25_000_000],
                ['Pengembangan Aplikasi CRM', 1, 150_000_000],
                ['Maintenance Bulanan', 6, 5_000_000],
                ['Pelatihan Staf', 3, 7_500_000],
                ['Lisensi Software', 10, 2_500_000],
            ];
            $statuses = ['paid', 'paid', 'paid', 'partial', 'sent', 'draft', 'paid', 'sent', 'paid', 'paid'];

            foreach ($statuses as $i => $status) {
                $client = $clients[$i % $clients->count()];
                $month = now()->month;
                $date = now()->setMonth(max(1, ($month - ($i % 10))))->startOfMonth()->addDays(rand(2, 25));

                $items = array_rand(array_flip(range(0, 4)), rand(1, 3));
                $items = is_array($items) ? $items : [$items];

                $subtotal = 0;
                $itemRows = [];
                foreach ($items as $idx) {
                    [$desc, $qty, $price] = $itemsPool[$idx];
                    $subtotal += $qty * $price;
                    $itemRows[] = compact('desc', 'qty', 'price');
                }

                $taxPercent = 11.0;
                $taxAmount = $subtotal * $taxPercent / 100;
                $total = $subtotal + $taxAmount;

                $invoice = Invoice::create([
                    'number' => sprintf('INV-%s-%04d', now()->year, $i + 1),
                    'doc_number' => \App\Services\DocHelper::nextDocNumber('INV', null, $date),
                    'unit' => 'Lot',
                    'client_id' => $client->id,
                    'invoice_date' => $date,
                    'due_date' => $date->copy()->addDays(14),
                    'subtotal' => $subtotal,
                    'tax_percent' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'discount' => 0,
                    'total' => $total,
                    'status' => $status,
                    'created_by' => $admin->id,
                ]);

                foreach ($itemRows as $row) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'description' => $row['desc'],
                        'qty' => $row['qty'],
                        'price' => $row['price'],
                        'amount' => $row['qty'] * $row['price'],
                    ]);
                }
            }
        }

        // ---------- Demo penawaran (format dokumen DBK) ----------
        if (\App\Models\Penawaran::count() === 0 && Client::count() > 0) {
            $rsud = Client::firstOrCreate(
                ['company' => 'RSUD Ciracas'],
                [
                    'contact_person' => 'Pimpinan dan Pengelola',
                    'address' => 'Jl. Cibubur I RT.3/RW.1, Cibubur, Ciracas',
                    'city' => 'Jakarta Timur',
                    'status' => 'active',
                    'created_by' => $admin->id,
                ]
            );

            $steps = implode("\n", [
                'Pengumpulan data berkas pendukung pengajuan SLF;',
                'Scan dan copy data berkas pendukung pengajuan SLF;',
                'Melaksanakan pemeriksaan data-data pendukung dan fisik bangunan;',
                'Memeriksa dan menghitung retribusi bangunan;',
                'Pengadaan Lisensi Pengkaji Teknis;',
                'Pengesahan Gambar As Built dan Laporan Kajian Teknis;',
                'Pemeriksaan Bangunan Bidang Arsitektur, Pengujian bidang Struktur, Mekanikal, Elektrikal dan Plumbing;',
                'Dengan waktu pengerjaan 5 bulan dimulai setelah SPK terbit.',
            ]);

            $date = now()->subMonth();
            $number = \App\Services\DocHelper::nextDocNumber('PNW', 'SLF', $date);

            $penawaran = \App\Models\Penawaran::create([
                'number' => $number,
                'doc_type_code' => 'SLF',
                'client_id' => $rsud->id,
                'date' => $date,
                'perihal' => 'Penawaran Jasa Pengurusan SLF',
                'work_title' => 'Biaya Pengurusan (SLF) RSUD Ciracas',
                'intro' => 'Sehubungan dengan akan diprosesnya perizinan Sertifikat Laik Fungsi (SLF) pada RSUD Ciracas, kami bermaksud mengajukan penawaran jasa konsultan perizinan.',
                'process_steps' => $steps,
                'include_ppn' => true,
                'ppn_percent' => 11,
                'termin1' => 30,
                'termin2' => 40,
                'termin3' => 30,
                'status' => 'sent',
                'created_by' => $admin->id,
            ]);

            $items = [
                ['A', 'BEBAN BIAYA TENAGA AHLI', 'Tenaga ahli Kelaikan Fungsi Aspek Arsitektur (Ahli Utama)', 1, 'org', 1, 9_500_000],
                ['A', 'BEBAN BIAYA TENAGA AHLI', 'Tenaga ahli Kelaikan Fungsi Aspek Struktur (Ahli Utama)', 1, 'org', 1, 8_500_000],
                ['A', 'BEBAN BIAYA TENAGA AHLI', 'Tenaga ahli Kelaikan Fungsi Aspek Elektrikal (Ahli Utama)', 1, 'org', 1, 9_500_000],
                ['A', 'BEBAN BIAYA TENAGA AHLI', 'Tenaga ahli Kelaikan Fungsi Aspek Mekanikal (Ahli Utama)', 1, 'org', 1, 16_000_000],
                ['A', 'BEBAN BIAYA TENAGA PENUNJANG', 'Drafter', 2, 'org', 2, 4_000_000],
                ['A', 'BEBAN BIAYA TENAGA PENUNJANG', 'Asisten Ahli', 4, 'org', 2, 4_500_000],
                ['A', 'BEBAN BIAYA TENAGA PENUNJANG', 'Operator', 2, 'org', 2, 3_500_000],
                ['B', 'BEBAN BIAYA PERALATAN', 'Sewa Peralatan Survey (Thermograph infrared, earth tester, dll)', 1, 'set', 1, 3_000_000],
                ['B', 'BEBAN BIAYA OPERASIONAL KANTOR', 'Biaya Cetak Kajian Gambar & ATK', 2, 'set', 1, 2_500_000],
                ['B', 'BEBAN BIAYA OPERASIONAL KANTOR', 'Biaya Transportasi', 1, 'lot', 1, 2_500_000],
            ];

            $totalA = 0; $totalB = 0; $sort = 0;
            foreach ($items as [$sec, $group, $desc, $vol, $unit, $mm, $price]) {
                $amount = $vol * $mm * $price;
                $sec === 'A' ? $totalA += $amount : $totalB += $amount;
                \App\Models\PenawaranItem::create([
                    'penawaran_id' => $penawaran->id,
                    'section' => $sec,
                    'group_label' => $group,
                    'description' => $desc,
                    'volume' => $vol,
                    'unit' => $unit,
                    'mm' => $mm,
                    'price' => $price,
                    'amount' => $amount,
                    'sort_order' => $sort++,
                ]);
            }

            $total = $totalA + $totalB;
            $penawaran->update([
                'total_a' => $totalA,
                'total_b' => $totalB,
                'total' => $total,
                'ppn_amount' => $total * 0.11,
                'grand_total' => $total * 1.11,
            ]);
        }

        // ---------- Demo expenses ----------
        if (Expense::count() === 0) {
            $categories = [
                ['Sewa Kantor', 15_000_000], ['Gaji & Benefit', 65_000_000], ['Pemasaran', 12_500_000],
                ['Operasional', 8_200_000], ['Perlengkapan', 4_300_000], ['Transportasi', 2_750_000],
            ];
            foreach (range(1, 10) as $i) {
                [$cat, $amount] = $categories[$i % count($categories)];
                Expense::create([
                    'category' => $cat,
                    'description' => 'Pengeluaran ' . strtolower($cat) . ' periode ' . now()->format('F'),
                    'amount' => $amount + rand(-500, 500) * 1000,
                    'expense_date' => now()->subDays(rand(0, 300)),
                    'created_by' => $admin->id,
                ]);
            }
        }
        // ---------- Demo karyawan ----------
        $employees = collect();
        if (\App\Models\Employee::count() === 0) {
            $rows = [
                ['Budi Santoso', 'Site Engineer', 'Teknis', 'budi@damarbirawa.com', '0812-1000-2001', 9_500_000, $staff->id],
                ['Rina Marlina', 'Admin & Finance', 'Finansial', 'rina@damarbirawa.com', '0812-1000-2002', 7_200_000, null],
                ['Agus Prasetyo', 'Drafter', 'Teknis', 'agus@damarbirawa.com', '0812-1000-2003', 6_800_000, null],
                ['Dewi Anggraini', 'Business Development', 'Umum', 'dewi@damarbirawa.com', '0812-1000-2004', 8_000_000, null],
                ['Joko Susilo', 'Surveyor', 'Teknis', 'joko@damarbirawa.com', '0812-1000-2005', 7_500_000, null],
            ];
            foreach ($rows as $i => $r) {
                $employees->push(\App\Models\Employee::create([
                    'name' => $r[0], 'position' => $r[1], 'department' => $r[2],
                    'email' => $r[3], 'phone' => $r[4], 'base_salary' => $r[5],
                    'status' => 'active',
                    'join_date' => now()->subMonths(6 + $i * 4)->startOfMonth(),
                    'user_id' => $r[6], 'created_by' => $admin->id,
                ]));
            }
        } else {
            $employees = \App\Models\Employee::all();
        }

        // ---------- Demo tugas ----------
        if (\App\Models\Task::count() === 0) {
            $tasks = [
                ['Susun RAB pengajuan SLF RSUD Ciracas', 'high', 'on_progress', 45, 5, $staff->id],
                ['Follow up penawaran apartemen Seasons City', 'urgent', 'pending', 0, 2, $staff->id],
                ['Rekap berkas IMB klien PT Maju Bersama', 'medium', 'completed', 100, -3, null],
                ['Survey lokasi proyek Kavling Keuangan Raya', 'high', 'completed', 100, -7, null],
                ['Update database klien & leads', 'low', 'pending', 0, 10, $staff->id],
                ['Siapkan laporan bulanan ke direktur', 'medium', 'on_progress', 30, 3, null],
                ['Cek dokumen kontrak termin 2 Seasons City', 'urgent', 'completed', 100, -1, null],
                ['Audit stok perlengkapan kantor', 'low', 'cancelled', 0, null, null],
            ];
            foreach ($tasks as $i => $t) {
                $due = $t[4] !== null ? now()->addDays($t[4]) : null;
                $completedAt = $t[2] === 'completed' ? now()->subDays(rand(0, 3)) : null;
                \App\Models\Task::create([
                    'title' => $t[0],
                    'description' => 'Deskripsi singkat untuk tugas contoh — silakan sesuaikan.',
                    'assigned_to' => $t[5] ?? $staff->id,
                    'employee_id' => $employees->isNotEmpty() ? $employees[$i % $employees->count()]->id : null,
                    'assigned_by' => $admin->id,
                    'due_date' => $due?->toDateString(),
                    'priority' => $t[1],
                    'status' => $t[2],
                    'progress' => $t[3],
                    'completed_at' => $completedAt,
                ]);
            }
        }

        // ---------- Demo absensi (30 hari terakhir, acak) ----------
        if (\App\Models\Attendance::count() === 0 && $employees->isNotEmpty()) {
            $statusPool = ['present', 'present', 'present', 'present', 'present', 'present', 'present', 'late', 'permit', 'sick', 'absent'];
            foreach ($employees as $employee) {
                foreach (range(1, 28) as $back) {
                    $day = now()->subDays($back);
                    // Lewati Sabtu/Minggu
                    if ($day->isWeekend()) {
                        continue;
                    }
                    $status = $statusPool[array_rand($statusPool)];
                    \App\Models\Attendance::create([
                        'employee_id' => $employee->id,
                        'date' => $day->toDateString(),
                        'check_in' => in_array($status, ['present', 'late']) ? ($status === 'late' ? '09:1' . rand(0, 9) : '07:4' . rand(0, 9)) : null,
                        'check_out' => in_array($status, ['present', 'late']) ? '17:0' . rand(0, 9) : null,
                        'status' => $status,
                        'created_by' => $admin->id,
                    ]);
                }
            }
        }
    }
}
