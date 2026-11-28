<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderOnboardingDraft extends Model
{
    protected $guarded = [];
    protected $casts = [
        'payload_json' => 'array',
        'submitted_at' => 'datetime',
        'last_saved_at' => 'datetime',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
