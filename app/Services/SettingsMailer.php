<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Smtp\Transport\SmtpTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mime\Email as SymfonyEmail;

/**
 * Sends mail using SMTP credentials stored in the settings table
 * (configurable from the admin dashboard) with graceful fallback
 * to the framework default transport (e.g. log driver).
 */
class SettingsMailer
{
    public function isConfigured(): bool
    {
        return Setting::get('smtp_host') && Setting::get('smtp_username');
    }

    public function send(string $to, string $subject, string $htmlBody): bool
    {
        try {
            $email = (new SymfonyEmail())
                ->from($this->fromAddress())
                ->to($to)
                ->subject($subject)
                ->html($htmlBody);

            $transport = $this->buildTransport();

            if ($transport === null) {
                // Fallback to framework default (log / mailtrap in local dev)
                Mail::html($htmlBody, fn ($message) => $message->to($to)->subject($subject));
            } else {
                (new SymfonyMailer($transport))->send($email);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Mail send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Render a Blade email template and send it, embedding the
     * company logo (CID attachment) when SMTP is configured so the
     * logo displays reliably in every mail client.
     */
    public function sendTemplate(string $to, string $subject, string $view, array $data = []): bool
    {
        try {
            $email = (new SymfonyEmail())
                ->from($this->fromAddress())
                ->to($to)
                ->subject($subject);

            $transport = $this->buildTransport();

            // Logo hanya bisa di-embed saat kirim via SMTP nyata;
            // pada fallback (log driver) template menampilkan badge DBK.
            $data['logoCid'] = $transport !== null ? $this->embedLogo($email) : null;
            $data['company'] = $data['company'] ?? Setting::get('company_name', config('app.name'));
            $data['settings'] = $this->identity();

            $html = view($view, $data)->render();

            $email->html($html);

            if ($transport === null) {
                Mail::html($html, fn ($message) => $message->to($to)->subject($subject));
            } else {
                (new SymfonyMailer($transport))->send($email);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Mail send failed: ' . $e->getMessage());
            return false;
        }
    }

    /** Attach the uploaded logo and return its cid: reference. */
    private function embedLogo(SymfonyEmail $email): ?string
    {
        try {
            $path = Setting::get('logo_path');
            if (! $path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return null;
            }

            $full = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
            $mime = mime_content_type($full) ?: 'image/png';
            if (! str_starts_with((string) $mime, 'image/') || in_array($mime, ['image/svg+xml'])) {
                return null; // SVG tidak didukung mayoritas mail client
            }

            return $email->embed(file_get_contents($full), 'logo@damarbirawa', $mime);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string,?string> */
    private function identity(): array
    {
        return [
            'name' => Setting::get('company_name', config('app.name')),
            'tagline' => Setting::get('company_tagline'),
            'address' => Setting::get('company_address'),
            'phone' => Setting::get('company_phone'),
            'email' => Setting::get('company_email'),
            'website' => Setting::get('company_website'),
        ];
    }

    private function buildTransport(): ?object
    {
        $host = Setting::get('smtp_host');
        $user = Setting::get('smtp_username');

        if (! $host || ! $user) {
            return null; // not configured -> default transport
        }

        $port = (int) (Setting::get('smtp_port', 587));
        $encryption = Setting::get('smtp_encryption', 'tls'); // tls | ssl | none
        $scheme = $encryption === 'ssl' ? 'smtps' : 'smtp';

        $dsn = new Dsn(
            $scheme,
            $host,
            $user,
            decrypt(Setting::get('smtp_password', '')),
            $port,
            $encryption === 'none' ? ['verify_peer' => false] : []
        );

        return (new SmtpTransportFactory)->create($dsn);
    }

    private function fromAddress(): string
    {
        $from = Setting::get('smtp_from_address', config('mail.from.address'));
        $name = Setting::get('company_name', config('app.name'));

        return $from ? sprintf('%s <%s>', $name, $from) : (string) config('mail.from.address');
    }
}
