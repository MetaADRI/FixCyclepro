<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceArea extends Model
{
    protected $guarded = [];

    protected $casts = [
        'center_lat' => 'float',
        'center_lng' => 'float',
        'default_radius_km' => 'float',
        'max_radius_km' => 'float',
        'min_lat' => 'float',
        'max_lat' => 'float',
        'min_lng' => 'float',
        'max_lng' => 'float',
        'boundary_json' => 'array',
        'is_enabled' => 'boolean',
    ];

    public function neighbourhoods()
    {
        return $this->hasMany(ServiceAreaNeighbourhood::class)->orderBy('sort_order')->orderBy('name');
    }
}
