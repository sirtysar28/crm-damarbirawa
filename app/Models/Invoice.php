<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'];

    protected $fillable = [
        'number', 'doc_number', 'client_id', 'penawaran_id', 'termin_no', 'spk_ref',
        'invoice_date', 'due_date', 'subtotal',
        'tax_percent', 'ppn_inclusive', 'tax_amount', 'discount', 'total', 'status',
        'terms', 'unit', 'payment_note', 'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'ppn_inclusive' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function penawaran(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class);
    }

    /** Label romawi termin, mis. "Termin I (30%)" */
    public function terminLabel(): ?string
    {
        if (! $this->termin_no || ! $this->penawaran) {
            return null;
        }

        $roman = ['I', 'II', 'III'][$this->termin_no - 1] ?? null;

        return $roman ? sprintf('Termin %s (%d%%)', $roman, $this->penawaran->terminPercent($this->termin_no)) : null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
