<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penawaran extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft', 'sent', 'won', 'lost'];

    public const DEFAULT_SECTION_A = 'BIAYA LANGSUNG PERSONIL';
    public const DEFAULT_SECTION_B = 'BIAYA OPERASIONAL';

    protected $fillable = [
        'number', 'doc_type_code', 'client_id', 'date', 'perihal', 'work_title',
        'intro', 'process_steps', 'section_a_label', 'section_b_label',
        'include_ppn', 'ppn_percent', 'include_pph',
        'termin1', 'termin2', 'termin3', 'termin_notes',
        'total_a', 'total_b', 'total', 'ppn_amount', 'grand_total', 'rounded_total',
        'tax_note', 'notes', 'status', 'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'include_ppn' => 'boolean',
        'include_pph' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PenawaranItem::class)->orderBy('sort_order');
    }

    public function sectionItems(string $section): HasMany
    {
        return $this->items()->where('section', $section);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Label seksi A/B (fallback ke standar DBK) */
    public function sectionLabel(string $section): string
    {
        return ($section === 'A'
            ? ($this->section_a_label ?: self::DEFAULT_SECTION_A)
            : ($this->section_b_label ?: self::DEFAULT_SECTION_B));
    }

    /** Persentase termin ke-n */
    public function terminPercent(int $no): ?int
    {
        return match ($no) {
            1 => (int) $this->termin1,
            2 => (int) $this->termin2,
            3 => (int) $this->termin3,
            default => null,
        };
    }

    /** Kalimat catatan pajak rekap — kustom, atau disusun otomatis dari flag PPh/PPN */
    public function taxNoteText(): ?string
    {
        if ($this->tax_note) {
            return $this->tax_note;
        }

        $pph = $this->include_pph ? 'sudah termasuk PPh' : 'belum termasuk PPh';
        $ppn = $this->include_ppn
            ? sprintf('belum termasuk PPN %s%% (ditagihkan terpisah)', rtrim(rtrim(number_format($this->ppn_percent, 2, '.', ''), '0'), '.'))
            : 'belum termasuk PPN';

        return sprintf('Biaya penawaran %s dan %s.', $pph, $ppn);
    }
}
