#!/usr/bin/env bash
# ============================================================
# DBK CRM — Sync aset Vite build → public/assets (tanpa Vite di server)
#
# Server/cPanel TIDAK butuh Node/npm karena layout memakai file statis:
#   public/assets/app.css, app.js, fonts.css, *.woff2
#
# Jalankan ini SETIAP KALI mengubah class Tailwind / JS di lokal:
#   ./bin/sync-assets.sh
# ============================================================
set -euo pipefail
cd "$(dirname "$0")/.."

echo "▶ npm run build..."
npm run build --silent

echo "▶ Salin hasil build ke public/assets (nama tetap)..."
cp public/build/assets/app-*.css  public/assets/app.css
cp public/build/assets/app-*.js   public/assets/app.js
cp public/build/assets/fonts-*.css public/assets/fonts.css

# Font woff/woff2 + perbaiki URL di dalam fonts.css
cp public/build/assets/*.woff public/build/assets/*.woff2 public/assets/ 2>/dev/null || true
sed -i '' 's|/build/assets/|/assets/|g' public/assets/fonts.css

echo "✔ Selesai — commit & upload folder public/assets ke hosting."
ls -lh public/assets | head -20
