<?php

namespace App\Services;

/**
 * 5-character captcha generator (GD + FreeType, font Sora ExtraBold).
 * Karakter besar, kontras tinggi & noise minimal — mudah dibaca manusia,
 * tetap cukup sulit untuk bot sederhana (rotasi, jitter, noise halus).
 * Kode disimpan hashed di session — tidak pernah dikirim ke klien.
 */
class CaptchaService
{
    public const LENGTH = 5;

    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa karakter membingungkan (I, O, 0, 1)

    public function generate(): array
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        }

        session(['captcha_hash' => hash('sha256', strtoupper($code)), 'captcha_expires' => now()->addMinutes(10)->timestamp]);

        return [$code, $this->render($code)];
    }

    public function verify(?string $input): bool
    {
        $hash = session('captcha_hash');
        $expires = session('captcha_expires');

        // Single-use: langsung dihapus setelah diverifikasi
        session()->forget(['captcha_hash', 'captcha_expires']);

        if (! $hash || ! $expires || time() > (int) $expires) {
            return false;
        }

        return hash_equals($hash, hash('sha256', strtoupper(trim((string) $input))));
    }

    private function render(string $code): string
    {
        $w = 260;
        $h = 80;
        $img = imagecreatetruecolor($w, $h);

        // ---- Latar: gradasi gelap lembut (kontras tinggi utk karakter terang) ----
        $bg1 = imagecolorallocate($img, 17, 26, 48);   // surface-2
        $bg2 = imagecolorallocate($img, 28, 29, 79);   // brand-950
        for ($x = 0; $x < $w; $x++) {
            $t = $x / $w;
            $r = (int) (17 + (28 - 17) * $t);
            $g = (int) (26 + (29 - 26) * $t);
            $b = (int) (48 + (79 - 48) * $t);
            imageline($img, $x, 0, $x, $h, imagecolorallocate($img, $r, $g, $b));
        }

        // ---- Noise halus (dikurangi drastis agar tidak mengganggu keterbacaan) ----
        imagesetthickness($img, 1);
        $softLine = imagecolorallocatealpha($img, 123, 149, 252, 96); // brand-300, alpha ~62%
        for ($i = 0; $i < 3; $i++) {
            imageline($img, random_int(-10, $w), random_int(0, $h), random_int(-10, $w), random_int(0, $h), $softLine);
        }

        $softDot = imagecolorallocatealpha($img, 148, 163, 184, 90);
        for ($i = 0; $i < 24; $i++) {
            imagesetpixel($img, random_int(0, $w), random_int(0, $h), $softDot);
        }

        // ---- Karakter: Sora ExtraBold besar, putih, rotasi & jitter ringan ----
        $font = dirname(__DIR__, 2) . '/resources/fonts/Sora-ExtraBold.ttf';
        $size = 30;

        // Jarak antar karakter merata, terpusat
        $slot = $w / (self::LENGTH + 0.6);
        $startX = ($w - ($slot * self::LENGTH)) / 2;

        // Outline gelap tipis utk ketajaman di area noise
        $shadow = imagecolorallocate($img, 10, 15, 30);
        $white = imagecolorallocate($img, 248, 250, 252);       // slate-50
        $accent = imagecolorallocate($img, 147, 197, 253);      // brand-200

        for ($i = 0; $i < self::LENGTH; $i++) {
            $char = $code[$i];
            $x = (int) ($startX + $i * $slot);
            $y = (int) ($h / 2 + $size * 0.36 + random_int(-3, 3)); // jitter vertikal kecil
            $angle = random_int(-8, 8);                          // rotasi ringan

            imagettftext($img, $size, $angle, $x + 2, $y + 2, $shadow, $font, $char); // shadow
            imagettftext($img, $size, $angle, $x, $y, $white, $font, $char);          // karakter

            // titik aksen kecil di bawah karakter (mempercantik, membantu urutan baca)
            imagefilledellipse($img, (int) ($x + $slot / 2 - 6), $h - 8, 4, 4, $accent);
        }

        // ---- Bingkai tipis ----
        imagerectangle($img, 0, 0, $w - 1, $h - 1, imagecolorallocatealpha($img, 255, 255, 255, 110));

        ob_start();
        imagepng($img, null, 7);
        imagedestroy($img);
        $data = ob_get_clean();

        return 'data:image/png;base64,' . base64_encode($data);
    }
}
