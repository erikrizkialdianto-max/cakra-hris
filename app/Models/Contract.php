<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    protected $fillable = ['employee_id', 'type', 'number', 'start_date', 'end_date', 'signed_date', 'note'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->start_date <= now() && (! $this->end_date || $this->end_date >= now());
    }
}
