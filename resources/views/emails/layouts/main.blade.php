<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>@yield('title', 'Notifikasi')</title>
</head>
<body style="margin:0;padding:0;background-color:#0b0d24;font-family:'Inter','Segoe UI',Arial,Helvetica,sans-serif;-webkit-font-smoothing:antialiased;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#0b0d24;padding:40px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;width:100%;background-color:#111a33;border-radius:18px;border:1px solid rgba(255,255,255,0.08);overflow:hidden;">

                {{-- ============ HEADER + LOGO ============ --}}
                <tr>
                    <td style="padding:24px 32px;background-color:#1c1d4f;border-bottom:1px solid rgba(255,255,255,0.08);">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                @if (!empty($logoCid))
                                    <td width="54" style="vertical-align:middle;">
                                        <img src="{{ $logoCid }}" alt="{{ $settings['name'] }}" width="46" height="46" style="display:block;width:46px;height:46px;border-radius:12px;border:1px solid rgba(255,255,255,0.15);">
                                    </td>
                                @else
                                    <td width="54" style="vertical-align:middle;">
                                        <div style="width:46px;height:46px;border-radius:12px;background-color:#5c70f6;text-align:center;line-height:46px;font-family:'Sora','Segoe UI',Arial,sans-serif;font-size:15px;font-weight:800;color:#ffffff;">DB</div>
                                    </td>
                                @endif
                                <td style="vertical-align:middle;padding-left:14px;">
                                    <p style="margin:0;font-family:'Sora','Segoe UI',Arial,sans-serif;font-size:15px;font-weight:800;color:#ffffff;letter-spacing:0.3px;">{{ strtoupper($settings['name']) }}</p>
                                    <p style="margin:3px 0 0;font-size:9px;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;color:#a1baff;">
                                        {{ $settings['tagline'] ?: 'Customer Relationship Management' }}
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- ============ KONTEN ============ --}}
                <tr>
                    <td style="padding:32px;">
                        @yield('content')
                    </td>
                </tr>

                {{-- ============ FOOTER IDENTITAS ============ --}}
                <tr>
                    <td style="padding:22px 32px;background-color:#0e1530;border-top:1px solid rgba(255,255,255,0.06);">
                        <p style="margin:0;font-family:'Sora','Segoe UI',Arial,sans-serif;font-size:11px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;">{{ strtoupper($settings['name']) }}</p>
                        @if ($settings['address'])
                            <p style="margin:5px 0 0;font-size:11px;line-height:1.7;color:#64748b;">
                                {{ $settings['address'] }}@if ($settings['phone']) &nbsp;•&nbsp; {{ $settings['phone'] }} @endif
                            </p>
                        @endif
                        @if ($settings['email'] || $settings['website'])
                            <p style="margin:3px 0 0;font-size:11px;color:#64748b;">
                                {{ $settings['email'] }}@if ($settings['website']) &nbsp;•&nbsp; <a href="{{ $settings['website'] }}" style="color:#7b95fc;text-decoration:none;">{{ $settings['website'] }}</a> @endif
                            </p>
                        @endif
                        <p style="margin:14px 0 0;font-size:10px;line-height:1.7;color:#475569;border-top:1px solid rgba(255,255,255,0.06);padding-top:12px;">
                            &copy; {{ date('Y') }} {{ $settings['name'] }} — Email otomatis, mohon jangan dibalas.<br>
                            Developed by <a href="https://trijayasolution.com" target="_blank" style="color:#7b95fc;text-decoration:none;font-weight:600;">Trijaya Solution</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
