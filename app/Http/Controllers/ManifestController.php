<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Dynamic PWA manifest — ikon otomatis mengikuti favicon yang
 * diunggah admin (menu Pengaturan → Logo & Favicon). Jika belum ada
 * favicon kustom, kembali ke ikon default DBK.
 */
class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $favicon = Setting::get('favicon_path');
        $company = trim((string) Setting::get('company_name', config('app.name')));
        $shortName = str_contains(mb_strtolower($company), 'damar')
            ? 'DBK CRM'
            : trim(mb_substr($company, 0, 12));
        $name = $shortName === 'DBK CRM' ? 'DBK CRM — Damar Birawa Karya' : $company;

        $icons = $favicon
            ? [
                ['src' => asset('storage/' . $favicon), 'sizes' => '192x192', 'purpose' => 'any'],
                ['src' => asset('storage/' . $favicon), 'sizes' => '512x512', 'purpose' => 'any'],
                ['src' => asset('storage/' . $favicon), 'sizes' => '512x512', 'purpose' => 'maskable'],
            ]
            : [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ];

        return response()->json([
            'name' => $name,
            'short_name' => $shortName,
            'description' => "Aplikasi CRM {$company} — klien, leads, penawaran, invoice & pengeluaran.",
            'lang' => 'id',
            'dir' => 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#f4f6fb',
            'theme_color' => '#5c70f6',
            'categories' => ['business', 'productivity'],
            'icons' => $icons,
            'shortcuts' => [
                ['name' => 'Dashboard', 'url' => '/dashboard', 'description' => 'Ringkasan statistik bisnis'],
                ['name' => 'Buat Penawaran', 'url' => '/penawarans/create', 'description' => 'Dokumen penawaran baru (PNW)'],
                ['name' => 'Invoice', 'url' => '/invoices', 'description' => 'Daftar invoice'],
            ],
        ])->header('Content-Type', 'application/manifest+json; charset=utf-8');
    }
}
