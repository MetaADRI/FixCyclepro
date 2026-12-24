<?php

namespace App\Models\Provider;

use Illuminate\Database\Eloquent\Model;

class ProviderNoShowReport extends Model
{
    protected $guarded = [];

    protected $casts = [
        'response_due_at' => 'datetime',
        'provider_responded_at' => 'datetime',
        'resolved_at' => 'datetime',
        'reported_arrival' => 'boolean',
        'reporter_flagged' => 'boolean',
    ];
}
