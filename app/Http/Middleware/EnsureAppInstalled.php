<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengarahkan pengunjung ke /install saat aplikasi belum ter-install
 * (file lock belum ada), dan mengunci halaman installer setelah
 * aplikasi ter-install.
 *
 * Sumber kebenaran tunggal: storage/app/installed.lock — dibuat pada
 * langkah terakhir web installer.
 */
class EnsureAppInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $onInstaller = $request->is('install') || $request->is('install/*');

        if (! file_exists($this->lockPath())) {
            return $onInstaller
                ? $next($request)
                : redirect()->route('install.welcome');
        }

        // Sudah ter-install — installer terkunci
        return $onInstaller
            ? redirect()->route('login')
            : $next($request);
    }

    private function lockPath(): string
    {
        return (string) config('installer.lock_path', storage_path('app/installed.lock'));
    }
}
