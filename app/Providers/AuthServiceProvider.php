<?php

namespace App\Providers;

use App\Models\Driver;
use App\Policies\ProviderPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Gate::policy(Driver::class, ProviderPolicy::class);
    }
}
