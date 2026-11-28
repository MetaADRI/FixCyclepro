<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderServiceOffering extends Model
{
    protected $guarded = [];
    protected $casts = [
        'price_amount' => 'float',
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
