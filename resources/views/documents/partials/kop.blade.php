@php
    $company = $settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA';
    $tagline = $settings['company_tagline'] ?? 'DESIGN AND PERMIT CONSULTING';
    $address = $settings['company_address'] ?? '';
    $phone = $settings['company_phone'] ?? '';
    $email = $settings['company_email'] ?? '';
    $website = $settings['company_website'] ?? '';
@endphp
<div class="kop">
    @if ($logoUrl ?? null)
        <img src="{{ $logoUrl }}" alt="Logo">
    @else
        <div class="kop-logo-fallback">DBK</div>
    @endif
    <div>
        <div class="kop-name">{{ strtoupper($company) }}</div>
        <div class="kop-tagline">{{ $tagline }}</div>
        <div class="kop-contact">
            @if ($address)Office : {{ $address }}<br>@endif
            @if ($phone || $email)Phone : {{ $phone }}@if ($email) &nbsp;•&nbsp; Email : {{ $email }}@endif @endif
        </div>
    </div>
</div>
