# Damarbirawa CRM — Laravel 13 + PHP 8.5

Rebuild modern dari aplikasi CRM lama (CodeIgniter/Perfex) ke **Laravel terbaru** dengan
**PHP 8.5**, hardening keamanan anti webshell (php2shell), dan UI baru.

## Fitur Utama

### 🔐 Keamanan
- **Laravel 13 + PHP 8.5** — framework terbaru, tanpa kode legacy
- **Anti-php2shell**: upload logo divalidasi ketat (hanya PNG/JPG/SVG/WEBP via MIME check),
  nama file acak, disimpan di `storage/app/public` (di luar webroot, tidak pernah dieksekusi)
- Security headers middleware (CSP, X-Frame-Options, nosniff, dll.)
- Rate limiting login (5x/menit), OTP (5x), resend OTP (3x)
- OTP 6 digit, hashed session, single-use, kedaluwarsa 5 menit
- Password hashing bcrypt, prepared statements via Eloquent, CSRF aktif di semua form

### 🎨 UI Modern
- Font **Sora** (judul) + **Inter** (body) via Google Fonts
- Dark theme glassmorphism, gradient, animasi fade-up/pop/float

### 🌀 Spinner Loader
- **Global page loader** — overlay dual-ring + progress bar saat navigasi antar halaman
- **Button spinner** — semua tombol submit otomatis berubah spinner (`btn-loading`)
- **AJAX loader** — `fetch` POST/PUT/DELETE otomatis memunculkan overlay
- **Chart loading overlay** — spinner saat merender grafik dashboard
- Skeleton shimmer & toasts

### 🔑 Login Berlapis
1. Email + password
2. **Captcha 5 karakter** (GD-generated, refresh AJAX, single-use, hash di session)
3. **OTP ke email** via SMTP yang dikonfigurasi sendiri di admin
   (saat SMTP belum diisi → fallback log driver untuk development)

### ⚙️ Pengaturan Admin
- Info umum perusahaan
- **Ganti logo** (upload aman)
- **Konfigurasi SMTP** (host/port/user/password terenkripsi/enkripsi/tls) + tombol kirim email tes

### 📊 Dashboard Animasi
- Stat cards dengan **count-up animation**
- **Bar chart** pendapatan vs pengeluaran (Chart.js, animasi staggered per bar)
- **Diagram Venn** Leads → Klien → Invoice Lunas (SVG animasi scale-in + core pulse)
- Distribusi status leads dengan progress bar animasi

### 📦 Modul CRM
- **Klien** — CRUD lengkap + pencarian
- **Leads** — CRUD, 6 status pipeline, PIC, estimasi nilai
- **Invoice** — multi-item dinamis, pajak/diskon, hitung total live, penomoran otomatis `INV-{tahun}-{0001}`
- **Pengeluaran** — CRUD + kategori
- Activity log semua aksi penting

### 📊 Laporan
Menu **Laporan** dengan 5 sub-menu lengkap filter periode (bulan/tahun) + tombol **Cetak/PDF**:
- **Penjualan** — rekap invoice, total dibayar/belum dibayar, top klien
- **Pengeluaran** — rekap biaya per kategori dengan proporsi
- **Pengeluaran vs Pendapatan** — grafik Chart.js 12 bulan, laba/rugi & margin
- **Prospek** — analisa pipeline leads, sumber prospek, rasio konversi, kinerja sales
- **Ringkasan Absensi** — rekap kehadiran per karyawan + tren harian

### ✅ Tugas
Pimpinan (admin) dapat memberi tugas ke pegawai: judul, deskripsi, tenggat,
prioritas (rendah→urgent), progres %, dan status. Pegawai hanya melihat tugasnya
sendiri dan dapat memperbarui progres; badge di sidebar menunjukkan tugas aktif.

### 👥 Karyawan
Manajemen data pegawai (jabatan, divisi, gaji, status) + **halaman kinerja**:
skor kinerja (kehadiran 50% + penyelesaian tugas 50%), rekap absensi 6 status,
riwayat tugas, dan tautan akun login. Dilengkapi modul **Absensi** harian
(check-in/out, hadir, terlambat, izin, sakit, cuti, alpa — 1 record/karyawan/hari).

### 📅 Kalender Aktivitas
Tampilan bulanan yang menggabungkan **tagihan jatuh tempo (invoice)**,
tenggat tugas, tanggal penawaran, dan pengeluaran — tagihan/tugas yang belum
lunas disorot + ring, plus ringkasan total tagihan belum lunas bulan berjalan.

### ⚙️ Fitur Pengaturan Lainnya
- **Log Aktivitas** — jejak seluruh aksi pengguna (filter modul/user/tanggal)
- **Tanda Tangan Digital** — upload gambar tanda tangan (PNG transparan,
validasi ketat anti-webshell) + nama/jabatan penandatangan; muncul otomatis
  di bagian tanda tangan saat laporan dicetak/disimpan PDF



## Menjalankan

```bash
composer install
cp .env.example .env        # sesuaikan DB
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

> **Server/cPanel TIDAK butuh Node/npm.** Aset CSS/JS sudah final di `public/assets/`
> (dimuat langsung tanpa Vite). npm hanya dibutuhkan di komputer lokal
> saat mengubah styling/JS: jalankan `./bin/sync-assets.sh` lalu upload
> ulang folder `public/assets/`.

## Konfigurasi SMTP (untuk OTP)

Login sebagai admin → **Pengaturan → Konfigurasi SMTP** → isi host/port/username/password
→ **Kirim Email Tes** untuk verifikasi. Contoh Gmail: `smtp.gmail.com:587` (TLS) + App Password.

## Testing

```bash
php artisan test   # 53 test: captcha, OTP flow, security upload, dashboard, SMTP, HR & laporan
```

## Deploy ke cPanel — Cepat (Web Installer) ⭐ CARA PALING MUDAH

1. **Upload** seluruh isi folder proyek ke hosting via File Manager (zip → extract),
   kecuali `node_modules`. Folder `vendor/` **ikut diupload** (sudah final, composer tidak wajib).
2. **Hapus file `.env`** jika ikut ter-upload (installer yang akan membuatnya).
3. cPanel → **Setup PHP App / MultiPHP**: PHP **8.2+**, aktifkan ekstensi
   `pdo_mysql, mbstring, gd, curl, intl, zip, openssl, fileinfo, dom, session`.
4. cPanel → **MySQL® Databases**: buat database + user, *Add User To Database* (ALL PRIVILEGES).
5. Arahkan **document root** domain ke folder `public/`.
6. Buka domain di browser → **installer otomatis muncul** (wizard 4 langkah):
   - **Langkah 1 — Syarat Server**: cek otomatis PHP/ekstensi/permission
   - **Langkah 2 — Database**: isi host/port/nama/user/password + tombol **Test Koneksi**
   - **Langkah 3 — Aplikasi & Admin**: nama aplikasi, perusahaan, **akun admin sendiri**,
     opsi sertakan data contoh
   - **Langkah 4 — Install**: tulis `.env`, buat `APP_KEY`, migrasi tabel, seed identitas,
     `storage:link`, lalu **installer terkunci otomatis** 🔒
7. Selesai — login dengan akun admin yang dibuat, lalu atur logo/favicon & SMTP.

> Installer aktif hanya saat aplikasi belum ter-install (tidak ada `.env` berisi APP_KEY
> dan tidak ada `storage/app/installed.lock`). Setelah selesai, URL `/install` otomatis
> redirect ke halaman login. Untuk install ulang: hapus kedua file tersebut.

## Deploy ke cPanel — Manual (tanpa installer)

### Langkah 1 — Persiapan File
1. Upload **seluruh isi folder proyek ini** ke hosting (via File Manager, zip lalu extract)
   — kecuali folder `node_modules` (tidak diperlukan di server).
2. **Folder `vendor/` ikut diupload apa adanya** — sudah final hasil `composer install`,
   sehingga composer **tidak wajib** dijalankan di server.
3. Di cPanel → **Setup PHP App / Select PHP Version**: pilih **PHP 8.2+**, aktifkan ekstensi
   `pdo_mysql, mbstring, gd, curl, intl, zip, openssl, fileinfo`.

### Langkah 2 — Database
Pilih salah satu:

**Opsi A — Import SQL siap pakai (paling mudah):**
1. cPanel → **MySQL Databases** → buat database + user, beri hak akses **ALL**.
2. cPanel → **phpMyAdmin** → pilih database → tab **Import** → upload
   `database/exports/crm_damarbirawa_full.sql` (atau versi `.gz`).
   Berisi struktur lengkap + data awal (akun admin, identitas perusahaan, contoh penawaran).

**Opsi B — Migrasi via Web Terminal (halaman admin):**
Jalankan tombol `php artisan migrate --seed` dari menu **Admin → Terminal** setelah login.

### Langkah 3 — Konfigurasi
1. Salin `.env.example` menjadi `.env`, sesuaikan `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
2. Generate APP_KEY: karena cPanel tidak punya terminal, **salin isi `APP_KEY` dari file `.env` lokal**
   (baris `APP_KEY=base64:...`) ke `.env` di server. Kunci yang sama aman dipakai di server.
3. **Document root domain diarahkan ke folder `public/`** (cPanel → Domains / MultiPHP → Document Root:
   `/home/user/crm-laravel/public`). Jika tidak bisa, gunakan `.htaccess` rewrite di root.

### Langkah 4 — Finalisasi via Web Terminal
Login `admin@damarbirawa.com` → menu **Terminal** (khusus admin):
- `php artisan storage:link` — agar logo & file upload tampil
- `php artisan optimize` — cache produksi
- Jika hosting mengizinkan `proc_open`: tombol **composer install** juga bisa dijalankan langsung
  dari halaman ini. Halaman Terminal juga menampilkan **Cek Syarat Server** (versi PHP, ekstensi,
  permission folder, koneksi DB) untuk memudahkan debugging.

> ⚠️ **Setelah live**: segera ganti password default admin & staff, dan hapus file
> `database/exports/*.sql` dari server jika tidak diperlukan lagi.

## Web Terminal (Khusus Admin)

Menu **Terminal** tersedia hanya untuk role admin — menjalankan whitelist perintah
(migrasi DB, seeder, composer install/update, cache optimize, storage link, info sistem)
langsung dari browser. Tidak ada input bebas — hanya tombol perintah terdefinisi,
perintah destruktif (`migrate:fresh`, `composer update`) meminta konfirmasi ekstra,
dan semua eksekusi tercatat di Activity Log.
# crm-damarbirawa
