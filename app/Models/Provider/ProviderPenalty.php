<?php

namespace App\Models\Provider;

use Illuminate\Database\Eloquent\Model;

class ProviderPenalty extends Model
{
    protected $guarded = [];

    protected $casts = [
        'stars' => 'integer',
        'appealed_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];
}
