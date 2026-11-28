<?php

use Illuminate\Support\Facades\Route;

Route::get('/neon-health', function () {
    $startedAt = microtime(true);

    try {
        $row = DB::connection('pgsql')->selectOne('SELECT current_database() as database, current_user as user, version() as version, inet_server_addr() as host');
        $tables = DB::connection('pgsql')->select('SELECT tablename FROM pg_tables WHERE schemaname = ? ORDER BY tablename LIMIT 10', ['public']);

        return response()->json([
            'status' => 'ok',
            'service' => 'postgres',
            'provider' => 'neon',
            'branch' => env('NEON_BRANCH'),
            'database' => $row->database,
            'user' => $row->user,
            'server_version' => explode(' ', $row->version)[1] ?? $row->version,
            'public_tables' => $tables,
            'latency_ms' => round((microtime(true) - $startedAt) * 1000, 1),
        ], 200);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'service' => 'postgres',
            'message' => $e->getMessage(),
        ], 503);
    }
})->name('health.db');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('web.login');
})->name('web.login')->middleware('throttle:30,1');

Route::get('/signup', function () {
    return view('web.signup');
})->name('web.signup')->middleware('throttle:30,1');

Route::get('/otp', function () {
    return view('web.otp');
})->name('web.otp')->middleware('throttle:30,1');

Route::get('/app', function () {
    return view('web.app.home');
})->name('web.home');

Route::get('/app/booking/new', function () {
    return view('web.app.booking-new');
})->name('web.booking.new');

Route::get('/app/booking/active', function () {
    return view('web.app.booking-active');
})->name('web.booking.active');

Route::get('/app/booking/active/{booking}', function ($booking) {
    return view('web.app.booking-active', ['booking' => $booking]);
})->name('web.booking.active.with');

Route::get('/app/bookings', function () {
    return view('web.app.bookings');
})->name('web.bookings');

Route::get('/app/bookings/{booking}', function ($booking) {
    return view('web.app.booking-detail', ['booking' => $booking]);
})->name('web.booking.detail');

Route::get('/app/wallet', function () {
    return view('web.app.wallet');
})->name('web.wallet');

Route::get('/app/profile', function () {
    return view('web.app.profile');
})->name('web.profile');

Route::get('/app/support', function () {
    return view('web.app.support');
})->name('web.support');

Route::get('/app/support/{slug}', function ($slug) {
    return view('web.app.support-page', ['slug' => $slug]);
})->name('web.support.page');

Route::get('/offline', function () {
    return view('web.offline');
})->name('web.offline');

Route::prefix('provider')->name('provider.')->group(function () {
    Route::middleware(['guest:provider', 'throttle:30,1'])->group(function () {
        Route::get('/login', [\App\Http\Controllers\Web\Provider\AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Web\Provider\AuthController::class, 'login'])->name('login.submit');
        Route::get('/login/otp', [\App\Http\Controllers\Web\Provider\AuthController::class, 'showOtpLogin'])->name('login.otp');
        Route::post('/login/otp/send', [\App\Http\Controllers\Web\Provider\AuthController::class, 'sendOtp'])->name('login.otp.send');
        Route::post('/login/otp', [\App\Http\Controllers\Web\Provider\AuthController::class, 'loginOtp'])->name('login.otp.submit');
    });
    Route::middleware(['provider.auth', 'throttle:120,1'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Web\Provider\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/onboarding', [\App\Http\Controllers\Web\Provider\OnboardingController::class, 'index'])->name('onboarding.index');
        Route::post('/onboarding/save', [\App\Http\Controllers\Web\Provider\OnboardingController::class, 'save'])->name('onboarding.save');
        Route::post('/onboarding/submit', [\App\Http\Controllers\Web\Provider\OnboardingController::class, 'submit'])->name('onboarding.submit');
        Route::post('/logout', [\App\Http\Controllers\Web\Provider\AuthController::class, 'logout'])->name('logout');
    });
});
