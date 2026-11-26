<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Penawaran;
use Illuminate\Support\Carbon;

/**
 * Utilitas dokumen resmi PT. Damar Birawa Karya:
 * - Terbilang angka → teks Indonesia
 * - Bulan romawi utk nomor dokumen
 * - Penomoran {seq}/DBK/{TIPE}/{KODE}/{ROMAWI}/{TAHUN} (counter global per tahun)
 */
class DocHelper
{
    /** Angka → "Seratus Tiga Puluh Juta ..." */
    public static function terbilang(float|int $n, bool $withRupiah = true): string
    {
        $n = (int) floor(abs($n));
        if ($n === 0) {
            $text = 'Nol';
        } else {
            $text = trim(self::penyebut($n));
            $text = ucwords(strtolower($text));
            $text = preg_replace('/\s+/', ' ', $text); // rapikan spasi ganda
        }

        return $withRupiah ? $text . ' Rupiah' : $text;
    }

    private static function penyebut(int $n): string
    {
        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($n < 12) {
            return $huruf[$n];
        }
        if ($n < 20) {
            return self::penyebut($n - 10) . ' belas';
        }
        if ($n < 100) {
            return self::penyebut((int) ($n / 10)) . ' puluh ' . self::penyebut($n % 10);
        }
        if ($n < 200) {
            return 'seratus ' . self::penyebut($n - 100);
        }
        if ($n < 1000) {
            return self::penyebut((int) ($n / 100)) . ' ratus ' . self::penyebut($n % 100);
        }
        if ($n < 2000) {
            return 'seribu ' . self::penyebut($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::penyebut((int) ($n / 1000)) . ' ribu ' . self::penyebut($n % 1000);
        }
        if ($n < 1_000_000_000) {
            return self::penyebut((int) ($n / 1_000_000)) . ' juta ' . self::penyebut($n % 1_000_000);
        }
        if ($n < 1_000_000_000_000) {
            return self::penyebut((int) ($n / 1_000_000_000)) . ' miliar ' . self::penyebut($n % 1_000_000_000);
        }

        return self::penyebut((int) ($n / 1_000_000_000_000)) . ' triliun ' . self::penyebut($n % 1_000_000_000_000);
    }

    /** 1 → I, 7 → VII, 12 → XII */
    public static function romanMonth(int $month): string
    {
        $map = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        return $map[max(1, min(12, $month))];
    }

    /**
     * Nomor dokumen berikutnya — counter global per tahun lintas modul
     * (Invoice & Penawaran berbagi urutan, sesuai arsip: 030 PNW, 048 INV, 070 PNW …).
     * Format: {seq:03d}/DBK/{TYPE}/{CODE?}/{ROMAN}/{YEAR}
     */
    public static function nextDocNumber(string $type, ?string $code, Carbon $date): string
    {
        $year = $date->year;
        $roman = self::romanMonth($date->month);
        $seq = 1;

        $all = collect()
            ->merge(Invoice::withTrashed()->whereYear('invoice_date', $year)->pluck('doc_number'))
            ->merge(Penawaran::withTrashed()->whereYear('date', $year)->pluck('number'));

        $all->each(function ($n) use (&$seq, $year) {
            if ($n && preg_match('/^(\d{1,4})\/DBK\//', $n, $m)) {
                $seq = max($seq, (int) $m[1] + 1);
            }
        });

        $codePart = $code ? "/{$code}" : '';

        return sprintf('%03d/DBK/%s%s/%s/%d', $seq, strtoupper($type), $codePart, $roman, $year);
    }

    /** Format tampilan rupiah: 130.425.000 */
    public static function rupiah(float|int $n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }
}
