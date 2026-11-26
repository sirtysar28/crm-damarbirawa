<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenawaranItem extends Model
{
    protected $fillable = [
        'penawaran_id', 'section', 'group_label', 'description',
        'volume', 'unit', 'education', 'experience', 'mm', 'price', 'amount', 'sort_order',
    ];

    public function penawaran(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class);
    }
}
