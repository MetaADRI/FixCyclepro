<?php

namespace App\Models\Provider;

use Illuminate\Database\Eloquent\Model;

class ProviderReliabilityEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'severity' => 'integer',
        'minutes_value' => 'integer',
        'meta_json' => 'array',
        'occurred_at' => 'datetime',
        'is_active' => 'boolean',
        'reversed_at' => 'datetime',
    ];
}
