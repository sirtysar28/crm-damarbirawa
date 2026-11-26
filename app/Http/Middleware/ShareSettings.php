<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShareSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $settings = Setting::allSettings();
        } catch (\Throwable) {
            // Database belum termigrasi — pakai default kosong agar app tetap hidup
            $settings = [];
        }

        $logo = $settings['logo_path'] ?? null;
        $favicon = $settings['favicon_path'] ?? null;

        view()->share('settings', $settings);
        view()->share('logoUrl', $logo ? asset('storage/' . $logo) : null);
        view()->share('faviconUrl', $favicon ? asset('storage/' . $favicon) : null);

        return $next($request);
    }
}
