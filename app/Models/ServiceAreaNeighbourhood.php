<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceAreaNeighbourhood extends Model
{
    protected $guarded = [];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'is_enabled' => 'boolean',
    ];

    public function serviceArea()
    {
        return $this->belongsTo(ServiceArea::class);
    }
}
