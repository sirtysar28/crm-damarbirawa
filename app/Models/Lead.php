<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    public const STATUSES = ['new', 'contacted', 'qualified', 'proposal', 'won', 'lost'];

    protected $fillable = [
        'name', 'company', 'email', 'phone', 'source', 'status',
        'estimated_value', 'notes', 'assigned_to', 'created_by',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
