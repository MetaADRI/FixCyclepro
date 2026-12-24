<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderPresenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AvailabilityController extends Controller
{
    public function toggle(Request $request, ProviderPresenceService $presence)
    {
        $driver = Auth::guard('provider')->user();
        $data = $request->validate([
            'is_active_now' => ['required', 'boolean'],
            'share_live_location' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $active = (bool) $data['is_active_now'];
        $shareLive = (bool) ($data['share_live_location'] ?? false);
        $hasGps = $active && isset($data['lat'], $data['lng']);
        if ($hasGps && !$shareLive) {
            $shareLive = true;
        }
        $driver = $presence->setActive($driver, $active, $shareLive);
        $driver = $presence->heartbeat($driver, $hasGps ? (float) $data['lat'] : null, $hasGps ? (float) $data['lng'] : null);
        $gpsSaved = false;
        if ($hasGps) {
            $areas = app(\App\Services\Provider\ServiceAreaService::class);
            $lat = (float) $data['lat'];
            $lng = (float) $data['lng'];
            if ($areas->canParticipateAt($lat, $lng)) {
                $driver->provider_service_lat = $lat;
                $driver->provider_service_lng = $lng;
                if (Schema::hasColumn('drivers', 'provider_location_updated_at')) {
                    $driver->provider_location_updated_at = now();
                }
                $driver->save();
                $gpsSaved = true;
            }
        }
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'is_active_now' => (bool) ($driver->is_active_now ?? false),
                'share_live_location' => (bool) ($driver->share_live_location ?? false),
                'last_seen_at' => optional($driver->last_seen_at)->toIso8601String(),
                'gps_saved' => $gpsSaved,
            ]);
        }
        $message = !$driver->is_active_now ? 'You are now offline.'
            : ($gpsSaved ? 'GPS pinpoint captured. You are now active and visible to nearby customers.' : 'You are now active and visible to nearby customers.');
        return back()->with('status', $message);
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
