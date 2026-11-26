@extends('layouts.doc')
@section('doc-title', 'Kwitansi ' . $invoice->doc_number)

@section('doc-content')
@php
    $company = $settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA';
    $director = $settings['signature_name'] ?? ($settings['director_name'] ?? 'Hendro Permana');
    $signerTitle = $settings['signature_title'] ?? 'Direktur';
    $docNo = $invoice->doc_number ?? $invoice->number;
    $kwtNo = str_replace('/INV/', '/KWT/', $docNo);
    $firstItem = $invoice->items->first();
@endphp

<div class="sheet" style="min-height:auto; padding-bottom:20mm;">
    @include('documents.partials.kop')

    <div class="doc-display" style="text-align:center; font-size:20px; font-weight:800; letter-spacing:0.25em; margin-top:24px; text-decoration:underline;">KWITANSI</div>
    <div style="text-align:center; font-weight:600; margin-top:2px;">No. {{ $kwtNo }}</div>

    <table style="width:88%; margin:26px auto 0; font-size:12.5px; line-height:2;">
        <tr>
            <td style="width:150px;">Sudah terima dari</td><td style="width:10px;">:</td>
            <td><strong>{{ $invoice->client->company }}</strong></td>
        </tr>
        <tr>
            <td>Banyaknya uang</td><td>:</td>
            <td class="terbilang" style="font-style:italic;">“{{ \App\Services\DocHelper::terbilang($invoice->total) }}”</td>
        </tr>
        <tr>
            <td>Untuk pembayaran</td><td>:</td>
            <td>{{ $firstItem?->description ?? 'Pekerjaan ' . $invoice->client->company }}</td>
        </tr>
        <tr>
            <td>Berdasarkan</td><td>:</td>
            <td>Invoice No. {{ $docNo }} tanggal {{ $invoice->invoice_date->translatedFormat('d-m-Y') }}@if($invoice->spk_ref) &nbsp;•&nbsp; No. SPK {{ $invoice->spk_ref }}@endif</td>
        </tr>
        <tr>
            <td style="vertical-align:top;">Jumlah Rp.</td><td style="vertical-align:top;">:</td>
            <td><span style="border:1.5px solid #0f172a; padding:4px 14px; font-weight:800; font-size:14px;">Rp {{ \App\Services\DocHelper::rupiah($invoice->total) }}</span></td>
        </tr>
    </table>

    <table style="width:88%; margin:20px auto 0; font-size:11.5px;">
        <tr>
            <td style="vertical-align:top;">
                <div class="doc-label" style="margin-bottom:3px;">Payment Detail (Transfer) :</div>
                @if (($settings['bank_name'] ?? '') && ($settings['bank_account'] ?? ''))
                    <div>NOMOR REK. <strong>{{ $settings['bank_account'] }}</strong></div>
                    <div>BANK <strong>{{ strtoupper($settings['bank_name']) }}</strong></div>
                    <div>an. <strong>{{ $settings['bank_holder'] ?? $company }}</strong></div>
                @else
                    <div style="color:#64748b;">— rekening belum dikonfigurasi —</div>
                @endif
            </td>
            <td style="vertical-align:top;">
                <div style="text-align:center;">
                    <div>{{ $settings['company_city'] ?? 'Tangerang' }}, {{ $invoice->invoice_date->translatedFormat('d F Y') }}</div>
                    <div style="font-weight:700;">{{ $company }}</div>
                    @include('documents.partials.ttd', ['h' => 74])
                    <div style="font-weight:700; text-decoration:underline;">{{ $director }}</div>
                    <div style="font-size:11px;">{{ $signerTitle }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-doc"><span>{{ $kwtNo }}</span><span>Kwitansi — {{ strtoupper($company) }}</span></div>
</div>
@endsection
