<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\User;
use App\Services\CaptchaService;
use App\Services\SettingsMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function __construct(
        private readonly CaptchaService $captcha,
        private readonly SettingsMailer $mailer,
    ) {}

    // ---------- LOGIN ----------

    public function showLogin()
    {
        return view('auth.login', ['captchaImage' => $this->captcha->generate()[1]]);
    }

    public function captchaImage()
    {
        return response()->json(['image' => $this->captcha->generate()[1]]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string', 'size:5'],
        ], [
            'captcha.size' => 'Captcha harus 5 karakter.',
        ]);

        // Rate limit: 5 attempts / minute per email+IP
        $throttleKey = strtolower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        // 1) Verify captcha first (anti-bot)
        if (! $this->captcha->verify($request->input('captcha'))) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors(['captcha' => 'Captcha salah. Silakan coba lagi.'])
                ->withInput($request->only('email'));
        }

        // 2) Verify credentials
        $user = User::where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors(['email' => 'Email atau password salah.'])
                ->withInput($request->only('email'));
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi administrator.'])
                ->withInput($request->only('email'));
        }

        RateLimiter::clear($throttleKey);

        // 3) OTP (opsional — dikendalikan dari Pengaturan Admin)
        if ($this->otpEnabled()) {
            $this->issueOtp($user);

            session([
                'otp_user_id' => $user->id,
                'otp_purpose' => 'login',
                'otp_masked_email' => $this->maskEmail($user->email),
            ]);

            return redirect()->route('otp.show')
                ->with('status', "Kode OTP telah dikirim ke {$this->maskEmail($user->email)}");
        }

        // Login langsung (OTP nonaktif)
        auth()->login($user);
        $request->session()->regenerate();
        ActivityLog::log('login', 'auth', "Login langsung tanpa OTP ({$user->email})");

        return redirect()->intended(route('dashboard'));
    }

    // ---------- OTP ----------

    public function showOtp(Request $request)
    {
        if (! session('otp_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'maskedEmail' => session('otp_masked_email'),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => ['required', 'digits:6']]);

        $userId = session('otp_user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        if (RateLimiter::tooManyAttempts("otp|{$userId}", 5)) {
            return redirect()->route('login')->withErrors(['email' => 'Terlalu banyak percobaan OTP. Silakan login ulang.']);
        }

        /** @var OtpCode|null $otp */
        $otp = OtpCode::where('user_id', $userId)
            ->where('purpose', 'login')
            ->whereNull('consumed_at')
            ->latest()
            ->first();

        if (! $otp || $otp->isExpired()) {
            RateLimiter::hit("otp|{$userId}", 300);
            return back()->withErrors(['otp' => 'Kode OTP kedaluwarsa. Silakan kirim ulang.']);
        }

        if (! hash_equals($otp->code, $request->input('otp'))) {
            $otp->increment('attempts');
            RateLimiter::hit("otp|{$userId}", 300);
            return back()->withErrors(['otp' => 'Kode OTP salah.']);
        }

        // Success
        $otp->update(['consumed_at' => now()]);
        RateLimiter::clear("otp|{$userId}");

        $user = User::findOrFail($userId);
        auth()->login($user, session('otp_remember', false));
        $request->session()->regenerate();
        session()->forget(['otp_user_id', 'otp_purpose', 'otp_masked_email', 'otp_remember']);

        ActivityLog::log('login', 'auth', "Login berhasil dengan verifikasi OTP ({$user->email})");

        return redirect()->intended(route('dashboard'));
    }

    public function resendOtp(Request $request)
    {
        $userId = session('otp_user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        if (RateLimiter::tooManyAttempts("otp-resend|{$userId}", 3)) {
            return back()->withErrors(['otp' => 'Terlalu sering kirim ulang. Tunggu beberapa menit.']);
        }

        $user = User::findOrFail($userId);

        // Invalidate previous codes
        OtpCode::where('user_id', $userId)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $this->issueOtp($user);
        RateLimiter::hit("otp-resend|{$userId}", 300);

        return back()->with('status', "Kode OTP baru telah dikirim ke {$this->maskEmail($user->email)}");
    }

    public function logout(Request $request)
    {
        ActivityLog::log('logout', 'auth', 'Logout');
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // ---------- helpers ----------

    private function otpEnabled(): bool
    {
        return Setting::get('otp_enabled', '0') === '1';
    }

    private function issueOtp(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        OtpCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'purpose' => 'login',
            'expires_at' => now()->addMinutes(5),
        ]);

        $company = Setting::get('company_name', config('app.name'));

        $this->mailer->sendTemplate($user->email, "[{$company}] Kode Verifikasi OTP", 'emails.otp', [
            'name' => $user->name,
            'code' => $code,
            'minutes' => 5,
        ]);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email);
        $len = strlen($local);
        $visible = max(1, (int) floor($len / 3));

        return substr($local, 0, $visible) . str_repeat('*', $len - $visible) . '@' . $domain;
    }
}
