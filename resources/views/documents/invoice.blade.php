@extends('layouts.doc')
@section('doc-title', 'Invoice ' . ($invoice->doc_number ?? $invoice->number))

@section('doc-content')
@php
    $company = $settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA';
    $director = $settings['signature_name'] ?? ($settings['director_name'] ?? 'Hendro Permana');
    $signerTitle = $settings['signature_title'] ?? 'Direktur';
    $docNo = $invoice->doc_number ?? $invoice->number;
    // Eksklusif: DPP = subtotal - diskon. Inklusif: subtotal tersimpan sudah DPP bersih diskon.
    $subtotal = $invoice->ppn_inclusive ? $invoice->subtotal : $invoice->subtotal - $invoice->discount;
    $inclusive = $invoice->ppn_inclusive && $invoice->tax_percent > 0;
    // Saat PPN inklusif, harga tersimpan = nilai termasuk pajak → tampilkan DPP (arsip 048)
    $unitDpp = fn ($item) => $inclusive ? $item->price * 100 / (100 + $invoice->tax_percent) : $item->price;
@endphp

<div class="sheet">
    @include('documents.partials.kop')

    <table style="width:100%; margin-top:18px; font-size:12px;">
        <tr>
            <td style="vertical-align:top; width:60%;">
                <div class="doc-label">To (Kepada)</div>
                <div style="font-weight:700; font-size:13px;">{{ $invoice->client->company }}</div>
                <div style="color:#475569; line-height:1.6;">
                    @if ($invoice->client->contact_person){{ $invoice->client->contact_person }}<br>@endif
                    {{ $invoice->client->address }}{{ $invoice->client->city ? ', ' . $invoice->client->city : '' }}
                </div>
            </td>
            <td style="vertical-align:top; text-align:right;">
                <div style="font-weight:700;">{{ $settings['company_city'] ?? 'Tangerang' }}, {{ $invoice->invoice_date->translatedFormat('d F Y') }}</div>
                <div class="doc-display" style="font-size:15px; font-weight:800; margin-top:6px;">INVOICE</div>
                <div style="font-weight:600;">No. {{ $docNo }}</div>
                @if ($invoice->terminLabel())
                    <div style="margin-top:4px;"><span style="border:1px solid #94a3b8; border-radius:999px; padding:1px 10px; font-size:10px; font-weight:700; color:#475569;">{{ $invoice->terminLabel() }}</span></div>
                @endif
                <div style="margin-top:6px; font-size:10.5px; color:#64748b;">Jatuh Tempo : {{ $invoice->due_date->translatedFormat('d F Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="doc" style="margin-top:16px;">
        <thead>
            <tr>
                <th style="width:28px;">No.</th>
                <th style="width:56px;">Quantity<br><span style="font-size:8.5px;">(Jumlah)</span></th>
                <th style="width:56px;">Unit<br><span style="font-size:8.5px;">(Satuan)</span></th>
                <th style="text-align:left;">Item Description <span style="font-size:8.5px;">(Deskripsi Pekerjaan)</span></th>
                <th style="width:92px;">Price Per Unit<br><span style="font-size:8.5px;">(Harga Satuan)</span></th>
                <th style="width:104px;">Total Price<br><span style="font-size:8.5px;">(Harga Total)</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $i => $item)
                <tr>
                    <td class="ctr">{{ $i + 1 }}</td>
                    <td class="ctr">{{ $item->qty }}</td>
                    <td class="ctr">{{ $invoice->unit ?: 'Lot' }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ \App\Services\DocHelper::rupiah(round($unitDpp($item))) }}</td>
                    <td class="num">{{ \App\Services\DocHelper::rupiah(round($unitDpp($item) * $item->qty)) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5" style="text-align:right;">Harga Sebelum Pajak{{ $invoice->discount > 0 ? ' (setelah diskon ' . \App\Services\DocHelper::rupiah($invoice->discount) . ')' : '' }}</td>
                <td class="num">{{ \App\Services\DocHelper::rupiah($subtotal) }}</td>
            </tr>
            @if ($invoice->tax_percent > 0)
                <tr>
                    <td colspan="5" style="text-align:right;">PPN {{ rtrim(rtrim(number_format($invoice->tax_percent, 2, '.', ''), '0'), '.') }} %</td>
                    <td class="num">{{ \App\Services\DocHelper::rupiah($invoice->tax_amount) }}</td>
                </tr>
            @endif
            <tr class="grand-row">
                <td colspan="5" style="text-align:right;">GRAND TOTAL &nbsp;Rp.</td>
                <td class="num">{{ \App\Services\DocHelper::rupiah($invoice->total) }}</td>
            </tr>
            <tr><td colspan="6" class="terbilang">Terbilang : “{{ \App\Services\DocHelper::terbilang($invoice->total) }}”</td></tr>
            @if ($invoice->spk_ref)
                <tr><td colspan="6" style="font-size:10.5px; color:#334155;">Berdasarkan {{ str_starts_with($invoice->spk_ref, 'Berdasarkan') ? '' : 'No. ' }}{{ $invoice->spk_ref }}</td></tr>
            @endif
            @if ($invoice->penawaran)
                <tr><td colspan="6" style="font-size:10.5px; color:#334155;">Mengacu pada Surat Penawaran No. {{ $invoice->penawaran->number }}</td></tr>
            @endif
        </tbody>
    </table>

    <table style="width:100%; margin-top:22px; font-size:11.5px;">
        <tr>
            <td style="vertical-align:top; width:58%;">
                <div class="doc-label" style="margin-bottom:4px;">Payment Details (Transfer Bank) :</div>
                @if (($settings['bank_name'] ?? '') && ($settings['bank_account'] ?? ''))
                    <div>Bank &nbsp;&nbsp;&nbsp;&nbsp;: <strong>{{ strtoupper($settings['bank_name']) }}</strong></div>
                    <div>No. Rek : <strong>{{ $settings['bank_account'] }}</strong></div>
                    <div>a.n. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <strong>{{ $settings['bank_holder'] ?? $company }}</strong></div>
                @else
                    <div style="color:#64748b;">— Konfigurasi rekening bank belum diisi (Pengaturan Admin) —</div>
                @endif
                @if ($invoice->payment_note)
                    <div style="margin-top:8px; color:#334155;">{{ $invoice->payment_note }}</div>
                @endif
                @if ($invoice->terms)
                    <div style="margin-top:8px; font-size:10.5px; color:#475569;">{{ $invoice->terms }}</div>
                @endif
            </td>
            <td style="vertical-align:top;">
                <div style="text-align:center;">
                    <div class="doc-label">Authorized By,</div>
                    <div style="font-weight:700; margin-top:2px;">{{ $company }}</div>
                    @include('documents.partials.ttd')
                    <div class="name" style="font-weight:700; text-decoration:underline;">{{ $director }}</div>
                    <div style="font-size:11px;">{{ $signerTitle }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-doc"><span>{{ $docNo }}</span><span>Invoice — {{ strtoupper($company) }}</span></div>
</div>
@endsection
