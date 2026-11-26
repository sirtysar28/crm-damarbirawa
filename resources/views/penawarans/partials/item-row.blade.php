@php
    $section = $item['section'] ?? 'A';
    $group = $item['group_label'] ?? '';
    $desc = $item['description'] ?? '';
    $vol = $item['volume'] ?? 1;
    $unit = $item['unit'] ?? 'org';
    $edu = $item['education'] ?? '';
    $exp = $item['experience'] ?? '';
    $mm = $item['mm'] ?? 1;
    $price = $item['price'] ?? '';
    $isB = $section === 'B';
@endphp
<div class="item-row grid grid-cols-12 items-center gap-2 {{ $isB ? 'bg-amber-50/40' : 'bg-brand-50/30' }} rounded-xl p-2">
    <span class="row-num col-span-2 lg:col-span-1 hidden lg:block text-center text-xs font-bold text-slate-400"></span>
    <input type="hidden" class="i-section" name="items[{{ $index }}][section]" value="{{ $section }}">
    <input class="input col-span-2 lg:col-span-2 !py-1.5 !text-xs" type="text" name="items[{{ $index }}][group_label]" placeholder="Grup (mis. TENAGA AHLI)" value="{{ $group }}" title="Grup — item dgn grup sama digabung & di-subtotal">
    <input class="input col-span-2 lg:col-span-3 !py-1.5 !text-xs" type="text" name="items[{{ $index }}][description]" placeholder="Uraian item *" value="{{ $desc }}" required>
    <input class="input i-vol col-span-1 !py-1.5 !text-xs" type="number" name="items[{{ $index }}][volume]" min="0" step="0.5" value="{{ $vol }}" title="Volume">
    <input class="input col-span-1 !py-1.5 !text-xs ctr" type="text" name="items[{{ $index }}][unit]" value="{{ $unit }}" title="Satuan">
    <input class="input col-span-2 lg:col-span-1 !py-1.5 !text-xs" type="text" name="items[{{ $index }}][education]" value="{{ $edu }}" placeholder="Pendidikan" title="Pendidikan minimal (mis. Strata 1 (S1)) — khusus BOQ kualifikasi">
    <input class="input col-span-2 lg:col-span-1 !py-1.5 !text-xs" type="text" name="items[{{ $index }}][experience]" value="{{ $exp }}" placeholder="Pengalaman" title="Pengalaman (mis. 10 Tahun/Ahli Utama)">
    <input class="input i-mm col-span-1 !py-1.5 !text-xs" type="number" name="items[{{ $index }}][mm]" min="0" step="0.5" value="{{ $mm }}" title="MM (Month/Man)">
    <input class="input i-price col-span-2 lg:col-span-1 !py-1.5 !text-xs" type="number" name="items[{{ $index }}][price]" min="0" step="1000" value="{{ $price }}" placeholder="Harga" title="Harga satuan">
    <div class="col-span-2 lg:col-span-1 flex lg:flex-col items-center justify-between lg:gap-0.5 gap-2">
        <span class="i-amount text-[9px] font-bold text-slate-500">Rp 0</span>
        <button type="button" class="remove-item rounded p-0.5 text-slate-400 transition hover:text-rose-500" title="Hapus baris">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
