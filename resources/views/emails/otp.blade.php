@extends('emails.layouts.main', ['title' => 'Kode Verifikasi OTP'])

@section('content')
    <h1 style="margin:0;font-family:'Sora','Segoe UI',Arial,sans-serif;font-size:20px;font-weight:800;color:#ffffff;">Kode Verifikasi OTP</h1>
    <p style="margin:12px 0 0;font-size:14px;line-height:1.65;color:#94a3b8;">
        Halo <strong style="color:#e2e8f0;">{{ $name }}</strong>, gunakan kode berikut untuk menyelesaikan proses login Anda:
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0;">
        <tr>
            <td align="center" style="background-color:#161d3d;border:1px solid rgba(123,149,252,0.35);border-radius:16px;padding:20px 32px;">
                <span style="font-family:'Sora','Courier New',monospace;font-size:34px;font-weight:800;letter-spacing:12px;color:#ffffff;">{{ $code }}</span>
            </td>
        </tr>
    </table>

    <p style="margin:0;font-size:13px;line-height:1.65;color:#94a3b8;">
        Kode ini berlaku selama <strong style="color:#e2e8f0;">{{ $minutes }} menit</strong>.
        Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai tim {{ $company }}.
    </p>
    <p style="margin:18px 0 0;font-size:12px;line-height:1.6;color:#64748b;">
        Jika Anda tidak meminta kode ini, abaikan email ini dan akun Anda tetap aman.
    </p>
@endsection
