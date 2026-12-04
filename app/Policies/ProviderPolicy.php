<?php

namespace App\Policies;

use App\Models\Driver;

class ProviderPolicy
{
    public function view(Driver $auth, Driver $driver): bool
    {
        return (int) $auth->id === (int) $driver->id && (int) $auth->merchant_id === (int) $driver->merchant_id;
    }
}
