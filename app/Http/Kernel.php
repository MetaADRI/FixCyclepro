<?php

namespace App\Http;

use App\Http\Middleware\DebugBarMiddleware;
use App\Http\Middleware\GlobalMiddleware;
use App\Providers\ComposerServiceProvider;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Laravel\Passport\Http\Middleware\CheckClientCredentials;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        \Illuminate\Http\Middleware\HandleCors::class,
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\SetProviderSessionCookie::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\TrustProxies::class,
        \App\Http\Middleware\Language::class,
        \App\Http\Middleware\ClickJackingPrevention::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            //\Illuminate\Session\Middleware\StartSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\AdminS3::class,
        ],

        'api' => [
            'throttle:10000,1',
            'bindings',
            \App\Http\Middleware\ApiLogMiddleware::class,
            \App\Http\Middleware\ApiS3Middleware::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'merchant' => \App\Http\Middleware\ApiMiddleware::class,
        'driver' => \App\Http\Middleware\DriverApi::class,
        'validuser' => \App\Http\Middleware\ValidUser::class,
        'timezone' => \App\Http\Middleware\Timezone::class,
        'isactiveuser' => \App\Http\Middleware\isActiveUser::class,
        'business_segment' => \App\Http\Middleware\BusinessSegmentMiddleware::class,
        'valid_business_segment' => \App\Http\Middleware\ValidBusinessSegmentMiddleware::class,
        'admin_language' =>  \App\Http\Middleware\AdminLanguage::class,
        'sp-admin' => \App\Http\Middleware\SpAdminMiddleware::class,
        'sp-admin-guest' => \App\Http\Middleware\SpAdminGuestMiddleware::class,
        'developer' => \App\Http\Middleware\DeveloperMiddleware::class,
        'developer-guest' => \App\Http\Middleware\DeveloperGuestMiddleware::class,
        'debugbar' => DebugBarMiddleware::class,
        'limit_api' => \App\Http\Middleware\IpRateLimitMiddleware::class,
        'client'=> CheckClientCredentials::class,
        'handyman-store-config' => \App\Http\Middleware\HandymanStoreConfig::class,
        'provider.auth' => \App\Http\Middleware\EnsureProviderAuthenticated::class,
    ];
}

