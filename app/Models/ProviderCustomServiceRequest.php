<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderCustomServiceRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
