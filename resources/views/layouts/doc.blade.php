<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('doc-title') — {{ $settings['company_name'] ?? 'DBK' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============ Dokumen resmi — gaya kertas A4 ============ */
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body {
            margin: 0;
            background: #e2e8f0;
            font-family: 'Inter', Arial, sans-serif;
            color: #0f172a;
            font-size: 12px;
        }
        h1, h2, h3, .doc-display { font-family: 'Sora', Arial, sans-serif; }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 10mm auto;
            padding: 14mm 16mm;
            background: #fff;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.18);
            position: relative;
        }

        /* Toolbar non-print */
        .doc-toolbar {
            position: fixed; top: 14px; right: 14px; z-index: 50;
            display: flex; gap: 8px;
        }
        .doc-toolbar button, .doc-toolbar a {
            font-family: 'Inter', sans-serif;
            font-size: 13px; font-weight: 600;
            padding: 9px 18px; border-radius: 10px; border: none;
            cursor: pointer; text-decoration: none;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18);
            transition: transform 0.15s ease;
        }
        .doc-toolbar button:hover, .doc-toolbar a:hover { transform: translateY(-1px); }
        .btn-print { background: #464eeb; color: #fff; }
        .btn-xls { background: #059669; color: #fff; }
        .btn-back { background: #fff; color: #334155; border: 1px solid #cbd5e1 !important; }

        /* Kop surat */
        .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px solid #0f172a; padding-bottom: 10px; }
        .kop img { height: 64px; width: 64px; object-fit: contain; }
        .kop-logo-fallback {
            height: 64px; width: 64px; border-radius: 14px;
            background: linear-gradient(135deg, #464eeb, #2e3189);
            color: #fff; font-family: 'Sora', sans-serif; font-weight: 800; font-size: 18px;
            display: flex; align-items: center; justify-content: center;
        }
        .kop-name { font-family: 'Sora', sans-serif; font-size: 17px; font-weight: 800; letter-spacing: 0.02em; }
        .kop-tagline { font-size: 10.5px; font-weight: 600; letter-spacing: 0.22em; text-transform: uppercase; color: #475569; margin-top: 1px; }
        .kop-contact { font-size: 9.5px; color: #64748b; margin-top: 4px; line-height: 1.5; }

        /* Tabel dokumen */
        table.doc { width: 100%; border-collapse: collapse; }
        table.doc th, table.doc td { border: 1px solid #334155; padding: 5px 8px; vertical-align: top; }
        table.doc thead th { background: #e8edfb; font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.03em; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .ctr { text-align: center; }

        .total-row td { font-weight: 700; background: #f1f5f9; }
        .grand-row td { font-weight: 800; background: #e8edfb; }

        .doc-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; font-weight: 600; }
        .terbilang { font-style: italic; font-size: 11.5px; }

        /* Blok tanda tangan */
        .signature { text-align: center; width: 260px; }
        .signature .space { height: 78px; }
        .signature .name { font-weight: 700; text-decoration: underline; }

        /* Tanda tangan digital — gambar dari Pengaturan, tengah dalam ruang ttd */
        .ttd-space { display: flex; align-items: center; justify-content: center; }
        .ttd-space img { max-height: 100%; max-width: 210px; object-fit: contain; }

        .footer-doc {
            position: absolute; bottom: 8mm; left: 16mm; right: 16mm;
            display: flex; justify-content: space-between;
            font-size: 8.5px; color: #94a3b8;
            border-top: 1px solid #e2e8f0; padding-top: 5px;
        }

        /* Print */
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; box-shadow: none; width: auto; min-height: auto; page-break-after: always; }
            .sheet:last-child { page-break-after: auto; }
            .doc-toolbar, .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="doc-toolbar no-print">
    <a class="btn-back" href="{{ url()->previous() ?: route('dashboard') }}">← Kembali</a>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    @yield('doc-toolbar')
</div>

@yield('doc-content')

</body>
</html>
