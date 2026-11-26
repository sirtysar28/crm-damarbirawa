@extends('emails.layouts.main', ['title' => 'Tes Konfigurasi SMTP'])

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 18px;">
        <tr>
            <td align="center" width="58" height="58" style="width:58px;height:58px;border-radius:16px;background-color:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.35);font-size:27px;line-height:58px;">✅</td>
        </tr>
    </table>
    <h1 style="margin:0;font-family:'Sora','Segoe UI',Arial,sans-serif;font-size:19px;font-weight:800;color:#ffffff;text-align:center;">SMTP Berhasil Dikonfigurasi!</h1>
    <p style="margin:12px 0 0;font-size:14px;line-height:1.7;color:#94a3b8;text-align:center;">
        Email tes ini dikirim dari <strong style="color:#34d399;">{{ $settings['name'] }} CRM</strong>.<br>
        Verifikasi OTP login &amp; notifikasi email siap digunakan. 🎉
    </p>
@endsection
