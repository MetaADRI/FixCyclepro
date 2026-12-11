<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderPresenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AvailabilityController extends Controller
{
    public function toggle(Request $request, ProviderPresenceService $presence)
    {
        $driver = Auth::guard('provider')->user();
        $data = $request->validate([
            'is_active_now' => ['required', 'boolean'],
            'share_live_location' => ['nullable', 'boolean'],
        ]);
        $driver = $presence->setActive($driver, (bool) $data['is_active_now'], (bool) ($data['share_live_location'] ?? false));
        $presence->heartbeat($driver);
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'is_active_now' => (bool) ($driver->is_active_now ?? false),
                'share_live_location' => (bool) ($driver->share_live_location ?? false),
                'last_seen_at' => optional($driver->last_seen_at)->toIso8601String(),
            ]);
        }
        return back()->with('status', $driver->is_active_now ? 'You are now active and visible to nearby customers.' : 'You are now offline.');
    }

    public function heartbeat(Request $request, ProviderPresenceService $presence)
    {
        $driver = Auth::guard('provider')->user();
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $driver = $presence->heartbeat($driver, isset($data['lat']) ? (float) $data['lat'] : null, isset($data['lng']) ? (float) $data['lng'] : null);
        return response()->json([
            'ok' => true,
            'is_active_now' => (bool) ($driver->is_active_now ?? false),
            'share_live_location' => (bool) ($driver->share_live_location ?? false),
            'last_seen_at' => optional($driver->last_seen_at)->toIso8601String(),
            'auto_off_hours' => (int) config('web.provider_auto_off_hours', 8),
            'heartbeat_timeout_minutes' => (int) config('web.provider_heartbeat_timeout_minutes', 10),
        ]);
    }
}
