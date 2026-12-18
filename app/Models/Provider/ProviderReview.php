<?php

namespace App\Models\Provider;

use Illuminate\Database\Eloquent\Model;

class ProviderReview extends Model
{
    protected $guarded = [];

    protected $casts = [
        'rating' => 'integer',
        'original_rating' => 'integer',
        'rating_tags' => 'array',
        'is_visible' => 'boolean',
        'is_auto' => 'boolean',
        'provider_replied_at' => 'datetime',
        'penalty_applied_at' => 'datetime',
        'penalty_reversed_at' => 'datetime',
    ];
}
