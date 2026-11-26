<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline — DBK CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0; min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: #f4f6fb; color: #0f172a;
            font-family: 'Inter', system-ui, sans-serif;
            padding: 24px; text-align: center;
        }
        .box { max-width: 380px; }
        .icon {
            width: 84px; height: 84px; margin: 0 auto 22px; border-radius: 24px;
            background: linear-gradient(135deg, #5c70f6, #2e3189);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 16px 36px -12px rgba(70, 78, 235, 0.5);
        }
        h1 { font-family: 'Sora', sans-serif; font-size: 21px; margin: 0 0 8px; }
        p { color: #64748b; font-size: 14px; line-height: 1.65; margin: 0 0 24px; }
        button {
            font-family: 'Inter', sans-serif; font-weight: 700; font-size: 14px;
            padding: 12px 28px; border: none; border-radius: 12px; cursor: pointer;
            color: #fff; background: linear-gradient(180deg, #5c70f6, #464eeb);
            box-shadow: 0 10px 22px -8px rgba(70, 78, 235, 0.55);
            transition: transform 0.15s ease;
        }
        button:active { transform: scale(0.96); }
        .hint { margin-top: 16px; font-size: 11.5px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 7h9.5a2.5 2.5 0 0 1 2.5 2.5V11h3.6a1.4 1.4 0 0 1 1.33 1.82l-1.28 4.11A2.2 2.2 0 0 1 16.56 18.5H3a1.5 1.5 0 0 1-1.5-1.5v-8.5A1.5 1.5 0 0 1 3 7Z"/>
                <path d="M5 7V5.2A2.2 2.2 0 0 1 7.2 3h4.6"/><path d="m4 21 1-2.5M17 21l1-2.5"/>
            </svg>
        </div>
        <h1>Anda Sedang Offline</h1>
        <p>
            Koneksi internet terputus. Halaman yang pernah dikunjungi tetap dapat
            diakses dari cache — coba muat ulang saat koneksi kembali.
        </p>
        <button onclick="location.reload()">🔄 Coba Lagi</button>
        <p class="hint">DBK CRM — PT. Damar Birawa Karya</p>
    </div>
</body>
</html>
