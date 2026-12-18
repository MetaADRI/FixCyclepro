<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Web PWA merchant credentials
    |--------------------------------------------------------------------------
    |
    | The web app (resources/js/app.js) talks to the same public API as the
    | mobile apps. Those endpoints are guarded by ApiMiddleware which expects
    | merchant credentials (public/secret key headers, a bearer token, or an
    | `access_pin` body field). The browser cannot hold a secret key, so the
    | web build authenticates the merchant with a server-injected `access_pin`
    | exposed to the page as `window.FixConfig`.
    |
    | Set these in .env to match the merchant whose countries/branding the web
    | app should serve. When unset, the API returns "unauthorised request".
    |
    */

    'merchant_id' => env('WEB_MERCHANT_ID'),

    'access_pin' => env('WEB_MERCHANT_ACCESS_PIN'),

    /*
    |--------------------------------------------------------------------------
    | Web display currency
    |--------------------------------------------------------------------------
    |
    | Currency shown across the web UI. Payment gateways keep their own
    | configuration and are intentionally not affected by this value.
    |
    */

    'currency' => env('WEB_CURRENCY', 'ZMW'),

    'currency_symbol' => env('WEB_CURRENCY_SYMBOL', 'K'),

    'provider_default_job_duration_minutes' => (int) env('PROVIDER_DEFAULT_JOB_DURATION_MINUTES', 60),

    'provider_overlap_buffer_minutes' => (int) env('PROVIDER_OVERLAP_BUFFER_MINUTES', 15),

    'provider_auto_confirm_hours' => (int) env('PROVIDER_AUTO_CONFIRM_HOURS', 48),

    'provider_heartbeat_timeout_minutes' => (int) env('PROVIDER_HEARTBEAT_TIMEOUT_MINUTES', 10),

    'provider_auto_off_hours' => (int) env('PROVIDER_AUTO_OFF_HOURS', 8),

    'provider_location_blur_meters' => (int) env('PROVIDER_LOCATION_BLUR_METERS', 150),

    'map_tile_url' => env('MAP_TILE_URL', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),

    'map_tile_attribution' => env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),

    'nominatim_base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),

    'nominatim_country_codes' => env('NOMINATIM_COUNTRY_CODES', 'zm'),

    'discovery_default_radius_km' => (float) env('DISCOVERY_DEFAULT_RADIUS_KM', 10),

    'discovery_max_radius_km' => (float) env('DISCOVERY_MAX_RADIUS_KM', 30),

    'engagement_daily_limit' => (int) env('WEB_ENGAGEMENT_DAILY_LIMIT', 10),

    'engagement_verified_phone_signup_status' => (int) env('WEB_ENGAGEMENT_VERIFIED_PHONE_SIGNUP_STATUS', 2),

    'engagement_require_verified_phone' => filter_var(env('WEB_ENGAGEMENT_REQUIRE_VERIFIED_PHONE', true), FILTER_VALIDATE_BOOLEAN),

    'engagement_arrival_radius_meters' => (int) env('WEB_ENGAGEMENT_ARRIVAL_RADIUS_METERS', 300),

    'engagement_eta_max_minutes' => (int) env('WEB_ENGAGEMENT_ETA_MAX_MINUTES', 240),

];
