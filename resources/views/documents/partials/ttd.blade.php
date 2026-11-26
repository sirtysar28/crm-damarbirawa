{{-- ============================================================
     Ruang tanda tangan digital dokumen (penawaran/invoice/kwitansi).
     Gambar ttd otomatis muncul bila sudah diunggah di
     Pengaturan → Tanda Tangan Digital; selain itu tetap kosong.
     Variabel opsional: $h (tinggi ruang, default 78px)
     ============================================================ --}}
@php
    $ttdPath = $settings['signature_path'] ?? null;
@endphp
<div class="ttd-space" style="height: {{ $h ?? 78 }}px;">
    @if ($ttdPath)
        <img src="{{ asset('storage/' . $ttdPath) }}" alt="Tanda tangan digital">
    @endif
</div>
