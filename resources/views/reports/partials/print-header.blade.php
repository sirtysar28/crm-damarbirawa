{{-- Kop laporan cetak: identitas perusahaan + judul & periode laporan --}}
@php
    $signaturePath = $settings['signature_path'] ?? null;
    $signatureName = $settings['signature_name'] ?? ($settings['director_name'] ?? '');
    $signatureTitle = $settings['signature_title'] ?? 'Direktur';
@endphp
<div class="report-print-header">
    <div class="flex items-center gap-4">
        @if ($logoUrl ?? null)
            <img src="{{ $logoUrl }}" alt="Logo" style="height:56px;width:auto;">
        @endif
        <div>
            <div class="report-company">{{ strtoupper($settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA') }}</div>
            @if ($settings['company_address'] ?? '')<div class="report-company-sub">{{ $settings['company_address'] }}</div>@endif
            @if (($settings['company_phone'] ?? '') || ($settings['company_email'] ?? ''))
                <div class="report-company-sub">{{ $settings['company_phone'] ?? '' }}@if ($settings['company_email'] ?? '') @if($settings['company_phone'] ?? '') • @endif{{ $settings['company_email'] }}@endif</div>
            @endif
        </div>
    </div>
    <div class="report-title-box">
        <div class="report-title">LAPORAN {{ strtoupper($reportTitle) }}</div>
        <div class="report-period">Periode: {{ $periodLabel }}</div>
        <div class="report-period">Dicetak: {{ now()->translatedFormat('d F Y H:i') }} — oleh {{ auth()->user()->name }}</div>
    </div>
</div>

{{-- Tanda tangan digital untuk laporan --}}
<div class="report-signature no-print-hidden">
    @if ($signaturePath)
        <img src="{{ asset('storage/' . $signaturePath) }}" alt="Tanda tangan" class="report-signature-img">
    @endif
    <div class="report-signature-name">{{ $signatureName ?: '( ' . ($settings['director_name'] ?? 'Direktur') . ' )' }}</div>
    <div class="report-signature-title">{{ $signatureTitle }}</div>
</div>
