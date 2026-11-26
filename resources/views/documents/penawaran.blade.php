@extends('layouts.doc')
@section('doc-title', 'Penawaran ' . $p->number)

@section('doc-toolbar')
    <a class="btn-xls" href="{{ route('penawarans.export', $p) }}">📊 Export Excel</a>
@endsection

@section('doc-content')
@php
    $company = $settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA';
    // Penandatangan: prioritas identitas ttd digital, fallback direktur
    $signerName = $settings['signature_name'] ?? ($settings['director_name'] ?? 'Hendro Permana');
    $signerTitle = $settings['signature_title'] ?? 'Direktur';
    $itemsA = $p->items->where('section', 'A');
    $itemsB = $p->items->where('section', 'B');
    $steps = array_filter(array_map('trim', explode("\n", (string) $p->process_steps)));

    // Nilai akhir penawaran: pakai DIBULATKAN bila diisi (arsip 070 lampiran-2)
    $nilai = $p->rounded_total ?: $p->grand_total;

    // Kolom kualifikasi (arsip 073 BOQ RSUD Ciracas: PENDIDIKAN MINIMAL / PENGALAMAN)
    $hasQual = $p->items->contains(fn ($i) => $i->education || $i->experience);
    $colspan = $hasQual ? 9 : 7;

    // Susun seksi → grup (item dgn grup sama digabung utk sub-total, arsip 070 lampiran-1)
    $buildGroups = fn ($items) => collect($items)->groupBy(fn ($i) => $i->group_label ?: '')
        ->map(fn ($group) => ['label' => $group->first()->group_label, 'items' => $group->values()])
        ->values();
    $sections = [];
    if ($itemsA->isNotEmpty()) $sections['A'] = $buildGroups($itemsA);
    if ($itemsB->isNotEmpty()) $sections['B'] = $buildGroups($itemsB);

    $terminLines = array_filter(array_map('trim', explode("\n", (string) $p->termin_notes)));
    $taxNote = $p->taxNoteText();
@endphp

{{-- ================= HALAMAN 1: SURAT PENAWARAN (PNW) ================= --}}
<div class="sheet">
    @include('documents.partials.kop')

    <table style="width:100%; margin-top:22px; font-size:12px;" border="0">
        <tr>
            <td style="vertical-align:top; width:58%; padding-right:18px;">
                <table style="font-size:12px; line-height:1.8;">
                    <tr><td style="width:70px;">Nomor</td><td style="width:8px;">:</td><td><strong>{{ $p->number }}</strong></td></tr>
                    <tr><td>Perihal</td><td>:</td><td>{{ $p->perihal }}</td></tr>
                </table>
            </td>
            <td style="vertical-align:top;">
                <div style="text-align:right;">{{ $p->date->translatedFormat('d F Y') }}</div>
                <div style="margin-top:10px; font-weight:600;">Kepada Yth.</div>
                <div style="font-weight:700;">{{ $p->client->contact_person ? 'Pimpinan/Pengelola' : 'Bapak/Ibu' }} {{ $p->client->contact_person ?? '' }}</div>
                <div style="font-weight:700;">{{ $p->client->company }}</div>
                <div style="font-size:11px; color:#475569;">{{ $p->client->address }}{{ $p->client->city ? ', ' . $p->client->city : '' }}</div>
                <div style="font-size:11px; color:#475569;">di Tempat</div>
            </td>
        </tr>
    </table>

    <p style="margin-top:20px;">Dengan hormat,</p>
    <p style="text-align:justify; line-height:1.7; margin-top:10px;">
        {{ $p->intro ?: 'Sehubungan dengan akan diprosesnya perizinan pada bangunan Bapak/Ibu, kami bermaksud mengajukan penawaran jasa konsultan perizinan.' }}
    </p>

    <p style="margin-top:10px;">Dengan ini kami mengajukan penawaran jasa untuk {{ strtolower($p->perihal) }} sebagai berikut :</p>

    <table class="doc" style="margin-top:8px;">
        <tr>
            <td class="ctr" style="width:28px;">1</td>
            <td>{{ $p->work_title }}</td>
            <td class="num" style="width:130px;">Rp {{ \App\Services\DocHelper::rupiah($nilai) }}</td>
        </tr>
        <tr>
            <td></td>
            <td colspan="2" style="font-size:10.5px; color:#475569;">(rincian biaya terlampir)</td>
        </tr>
        <tr>
            <td colspan="3" class="terbilang">Terbilang : “{{ \App\Services\DocHelper::terbilang($nilai) }}”</td>
        </tr>
    </table>

    @if ($steps)
        <p style="margin-top:14px;"><strong>2.&nbsp;&nbsp;Tahapan Proses Pekerjaan, antara lain :</strong></p>
        <ul style="margin:6px 0 0 20px; line-height:1.9; padding:0;">
            @foreach ($steps as $step)
                    <li>{{ ltrim($step, '●- ') }}</li>
            @endforeach
        </ul>
    @endif

    <p style="margin-top:16px; text-align:justify; line-height:1.7;">
        Demikian penawaran ini kami ajukan, besar harapan kami dapat bekerja sama dengan Bapak/Ibu.
        Atas perhatian dan kerja samanya kami ucapkan terima kasih.
    </p>

    <table style="width:100%; margin-top:26px;"><tr><td></td>
        <td class="signature">
            <div>Hormat Kami,</div>
            <div style="font-weight:700; margin-top:2px;">{{ $company }}</div>
            @include('documents.partials.ttd')
            <div class="name">{{ $signerName }}</div>
            <div style="font-size:11px;">{{ $signerTitle }}</div>
        </td>
    </tr></table>

    <div class="footer-doc"><span>{{ $p->number }}</span><span>Halaman 1 — Surat Penawaran</span></div>
</div>

{{-- ================= HALAMAN 2: LAMPIRAN 1 — RAB ================= --}}
<div class="sheet">
    @include('documents.partials.kop')

    <table style="width:100%; margin-top:20px; font-size:11.5px;">
        <tr><td style="width:60px; vertical-align:top; font-weight:600;">Lampiran 1</td>
            <td style="vertical-align:top;">
                <div class="doc-display" style="font-size:14px; font-weight:800;">RENCANA ANGGARAN BIAYA</div>
                <div style="font-weight:600;">RINCIAN BIAYA LANGSUNG PERSONIL DAN OPERASIONAL</div>
                <div style="font-weight:700; text-transform:uppercase;">{{ $p->work_title }}</div>
            </td>
        </tr>
    </table>

    <table class="doc" style="margin-top:14px;">
        <thead>
            <tr>
                <th style="width:26px;">No.</th>
                <th style="text-align:left;">Uraian</th>
                @if ($hasQual)
                    <th style="width:74px;">Pendidikan<br>Minimal</th>
                    <th style="width:80px;">Pengalaman</th>
                @endif
                <th style="width:52px;">Volume</th>
                <th style="width:50px;">Satuan</th>
                <th style="width:66px;">MM<br><span style="font-size:8.5px;">Month/Man</span></th>
                <th style="width:88px;">Harga Satuan (Rp)</th>
                <th style="width:98px;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sectionTotals = [];
                $romans = ['I', 'II', 'III', 'IV', 'V', 'VI'];
            @endphp
            @foreach ($sections as $sec => $groups)
                @php($secTotal = 0)
                <tr><td colspan="{{ $colspan }}" style="font-weight:700; background:#f8fafc;">{{ $sec }}. {{ strtoupper($p->sectionLabel($sec)) }}</td></tr>
                @foreach ($groups as $gi => $group)
                    @if ($group['label'])
                        <tr><td colspan="{{ $colspan }}" style="font-weight:600; font-size:11px;">{{ strtoupper($group['label']) }}</td></tr>
                    @endif
                    @php($groupTotal = 0)
                    @foreach ($group['items'] as $item)
                        <tr>
                            <td class="ctr">{{ $loop->iteration }}</td>
                            <td>{{ $item->description }}</td>
                            @if ($hasQual)
                                <td class="ctr" style="font-size:10px;">{{ $item->education }}</td>
                                <td class="ctr" style="font-size:10px;">{{ $item->experience }}</td>
                            @endif
                            <td class="ctr">{{ rtrim(rtrim(number_format($item->volume, 1, '.', ''), '0'), '.') }}</td>
                            <td class="ctr">{{ $item->unit }}</td>
                            <td class="ctr">{{ $item->section === 'A' ? rtrim(rtrim(number_format($item->mm, 1, '.', ''), '0'), '.') : '—' }}</td>
                            <td class="num">{{ \App\Services\DocHelper::rupiah($item->price) }}</td>
                            <td class="num">{{ \App\Services\DocHelper::rupiah($item->amount) }}</td>
                        </tr>
                        @php($groupTotal += $item->amount)
                    @endforeach
                    @if ($group['label'] && $groups->count() > 1)
                        {{-- Sub-total per grup (arsip 070: "Sub Total I. 252.000.000") --}}
                        <tr style="background:#f8fafc;">
                            <td colspan="{{ $colspan - 1 }}" style="text-align:right; font-size:10.5px; font-weight:600;">Sub Total {{ $romans[$gi] ?? $gi + 1 }}. {{ strtoupper($group['label']) }}</td>
                            <td class="num" style="font-weight:600;">{{ \App\Services\DocHelper::rupiah($groupTotal) }}</td>
                        </tr>
                    @endif
                    @php($secTotal += $groupTotal)
                @endforeach
                @php($sectionTotals[$sec] = $secTotal)
                <tr class="total-row">
                    <td colspan="{{ $colspan - 1 }}" style="text-align:right;">TOTAL {{ $sec }} — {{ strtoupper($p->sectionLabel($sec)) }}</td>
                    <td class="num">{{ \App\Services\DocHelper::rupiah($secTotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Ringkasan bawah RAB (arsip 073 BOQ: JUMLAH / PPN / TOTAL) --}}
    @php($rabTotal = array_sum($sectionTotals))
    @if ($p->include_ppn || $p->rounded_total)
        <table class="doc" style="margin-top:8px;">
            <tr><td colspan="2" style="text-align:right;">JUMLAH</td><td class="num" style="width:120px;">{{ \App\Services\DocHelper::rupiah($rabTotal) }}</td></tr>
            @if ($p->include_ppn)
                <tr><td colspan="2" style="text-align:right;">PPN {{ rtrim(rtrim(number_format($p->ppn_percent, 2, '.', ''), '0'), '.') }} %</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->ppn_amount) }}</td></tr>
            @endif
            <tr class="total-row"><td colspan="2" style="text-align:right;">TOTAL</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->grand_total) }}</td></tr>
            @if ($p->rounded_total && (float) $p->rounded_total !== (float) $p->grand_total)
                <tr class="grand-row"><td colspan="2" style="text-align:right;">DIBULATKAN</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->rounded_total) }}</td></tr>
            @endif
        </table>
    @endif

    <p class="terbilang" style="margin-top:8px;">Terbilang : “{{ \App\Services\DocHelper::terbilang($nilai) }}”</p>

    <div class="footer-doc"><span>{{ $p->number }}</span><span>Halaman 2 — Lampiran 1: RAB</span></div>
</div>

{{-- ================= HALAMAN 3: LAMPIRAN 2 — REKAPITULASI ================= --}}
<div class="sheet">
    @include('documents.partials.kop')

    <table style="width:100%; margin-top:20px; font-size:11.5px;">
        <tr><td style="width:60px; vertical-align:top; font-weight:600;">Lampiran 2</td>
            <td style="vertical-align:top;">
                <div class="doc-display" style="font-size:14px; font-weight:800;">REKAPITULASI HARGA PENAWARAN</div>
                <div style="font-weight:700; text-transform:uppercase;">{{ $p->work_title }}</div>
            </td>
        </tr>
    </table>

    <table class="doc" style="margin-top:14px;">
        <thead>
            <tr><th style="width:34px;">NO</th><th style="text-align:left;">URAIAN KEGIATAN</th><th style="width:140px;">JUMLAH HARGA (Rp)</th></tr>
        </thead>
        <tbody>
            @foreach ($sections as $sec => $groups)
                <tr><td class="ctr">{{ $sec }}.</td><td>{{ strtoupper($p->sectionLabel($sec)) }}</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->{'total_' . strtolower($sec)}) }}</td></tr>
            @endforeach
            <tr class="total-row"><td></td><td style="text-align:right;">JUMLAH ({{ implode(' + ', array_keys($sections)) }})</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->total) }}</td></tr>
            @if ($p->include_ppn)
                <tr><td></td><td style="text-align:right;">PPN {{ rtrim(rtrim(number_format($p->ppn_percent, 2, '.', ''), '0'), '.') }}%</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->ppn_amount) }}</td></tr>
            @endif
            <tr class="grand-row"><td></td><td style="text-align:right;">GRAND TOTAL</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->grand_total) }}</td></tr>
            @if ($p->rounded_total)
                <tr class="grand-row"><td></td><td style="text-align:right;">DIBULATKAN (Rp)</td><td class="num">{{ \App\Services\DocHelper::rupiah($p->rounded_total) }}</td></tr>
            @endif
        </tbody>
    </table>

    <p class="terbilang" style="margin-top:8px;">Terbilang : “{{ \App\Services\DocHelper::terbilang($nilai) }}”</p>

    <p style="margin-top:12px;"><strong>Catatan:</strong></p>
    <ul style="margin:4px 0 0 20px; line-height:1.8;">
        @if ($terminLines)
            {{-- Teks termin kustom per dokumen (arsip 030: trigger K3 Disnaker / RKK Damkar) --}}
            @foreach ($terminLines as $line)<li>{{ $line }}</li>@endforeach
        @else
            <li>Termin I sebesar {{ $p->termin1 }}% saat SPK diterima;</li>
            <li>Termin II sebesar {{ $p->termin2 }}% dari Nilai Pekerjaan setelah Paparan Kajian Teknis disetujui;</li>
            <li>Termin III sebesar {{ $p->termin3 }}% setelah dokumen/Sertifikat terbit;</li>
        @endif
        @if (($settings['bank_name'] ?? '') && ($settings['bank_account'] ?? ''))
            <li>Pembayaran dapat ditransfer ke Rekening Bank {{ $settings['bank_name'] }} {{ $settings['bank_account'] }} a.n. {{ $settings['bank_holder'] ?? $company }};</li>
        @endif
        @if ($taxNote)
            <li>{{ $taxNote }}</li>
        @endif
    </ul>
    @if ($p->notes)
        <p style="margin-top:6px; font-size:11.5px; color:#334155;">{{ $p->notes }}</p>
    @endif

    <table style="width:100%; margin-top:30px;"><tr><td></td>
        <td class="signature">
            <div>{{ $p->date->translatedFormat('d F Y') }}</div>
            <div style="font-weight:700; margin-top:2px;">Hormat Kami,</div>
            <div style="font-weight:700;">{{ $company }}</div>
            @include('documents.partials.ttd')
            <div class="name">{{ $signerName }}</div>
            <div style="font-size:11px;">{{ $signerTitle }}</div>
        </td>
    </tr></table>

    <div class="footer-doc"><span>{{ $p->number }}</span><span>Halaman 3 — Lampiran 2: Rekapitulasi</span></div>
</div>
@endsection
