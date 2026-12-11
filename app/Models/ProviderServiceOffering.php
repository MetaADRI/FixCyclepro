<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderServiceOffering extends Model
{
    protected $guarded = [];
    protected $casts = [
        'price_amount' => 'float',
        'price_from' => 'float',
        'price_to' => 'float',
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function serviceType()
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function segment()
    {
        return $this->belongsTo(Segment::class);
    }
}
