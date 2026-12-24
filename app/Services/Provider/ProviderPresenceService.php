<?php

namespace App\Services\Provider;

use App\Models\Driver;
use Illuminate\Support\Facades\Schema;

class ProviderPresenceService
{
    public function setActive(Driver $driver, bool $active, bool $shareLiveLocation = false): Driver
    {
        $now = now();
        if (Schema::hasColumn('drivers', 'is_active_now')) {
            $driver->is_active_now = $active;
        }
        if (Schema::hasColumn('drivers', 'last_seen_at')) {
            $driver->last_seen_at = $now;
        }
        if (Schema::hasColumn('drivers', 'active_since_at')) {
            $driver->active_since_at = $active ? ($driver->active_since_at ?: $now) : null;
        }
        if (Schema::hasColumn('drivers', 'share_live_location')) {
            $driver->share_live_location = $active ? $shareLiveLocation : false;
            if (!$active && Schema::hasColumn('drivers', 'location_source') && $driver->location_source === 'live') {
                $driver->location_source = 'base';
            }
        }
        $driver->save();
        return $driver->fresh();
    }

    public function heartbeat(Driver $driver, ?float $lat = null, ?float $lng = null): Driver
    {
        $this->expireIfStale($driver);
        $driver->refresh();
        $now = now();
        $active = $driver->is_active_now ?? false;
        if (!$active) {
            return $driver;
        }

        $autoOffHours = max(1, (int) config('web.provider_auto_off_hours', 8));
        $activeSince = $this->asCarbon($driver->active_since_at ?? $driver->last_seen_at);
        if ($activeSince && $activeSince->lt($now->copy()->subHours($autoOffHours))) {
            return $this->setActive($driver, false, false);
        }

        if (Schema::hasColumn('drivers', 'last_seen_at')) {
            $driver->last_seen_at = $now;
        }

        $shareLive = (bool) ($driver->share_live_location ?? false);
        if ($shareLive && $this->validLatLng($lat, $lng)) {
            if (Schema::hasColumn('drivers', 'live_lat')) $driver->live_lat = $lat;
            if (Schema::hasColumn('drivers', 'live_lng')) $driver->live_lng = $lng;
            if (Schema::hasColumn('drivers', 'location_source')) $driver->location_source = 'live';
            if (Schema::hasColumn('drivers', 'provider_location_updated_at')) $driver->provider_location_updated_at = $now;
        } elseif (Schema::hasColumn('drivers', 'location_source') && !$shareLive) {
            $driver->location_source = $this->hasBaseLocation($driver) ? 'base' : $driver->location_source;
        }
        $driver->save();
        return $driver->fresh();
    }

    public function expireIfStale(Driver $driver): bool
    {
        if (!Schema::hasColumn('drivers', 'is_active_now') || !$driver->is_active_now) {
            return false;
        }
        $timeout = max(1, (int) config('web.provider_heartbeat_timeout_minutes', 10));
        $lastSeen = $this->asCarbon($driver->last_seen_at);
        $activeSince = $this->asCarbon($driver->active_since_at);
        $autoOffHours = max(1, (int) config('web.provider_auto_off_hours', 8));
        $now = now();
        $staleHeartbeat = !$lastSeen || $lastSeen->lt($now->copy()->subMinutes($timeout));
        $staleAutoOff = $activeSince && $activeSince->lt($now->copy()->subHours($autoOffHours));
        if ($staleHeartbeat || $staleAutoOff) {
            $this->setActive($driver, false, false);
            return true;
        }
        return false;
    }

    public function effectiveLocation(Driver $driver): array
    {
        $this->expireIfStale($driver);
        $driver->refresh();
        $shareLive = (bool) ($driver->share_live_location ?? false);
        if ($shareLive && $this->validLatLng($driver->live_lat ?? null, $driver->live_lng ?? null)) {
            return ['lat' => (float) $driver->live_lat, 'lng' => (float) $driver->live_lng, 'source' => 'live'];
        }
        if ($this->validLatLng($driver->provider_service_lat ?? null, $driver->provider_service_lng ?? null)) {
            return ['lat' => (float) $driver->provider_service_lat, 'lng' => (float) $driver->provider_service_lng, 'source' => 'base'];
        }
        if ($this->validLatLng($driver->current_latitude ?? null, $driver->current_longitude ?? null)) {
            return ['lat' => (float) $driver->current_latitude, 'lng' => (float) $driver->current_longitude, 'source' => 'current'];
        }
        return ['lat' => null, 'lng' => null, 'source' => null];
    }

    public function publicLocation(Driver $driver): array
    {
        $loc = $this->effectiveLocation($driver);
        if ($loc['lat'] === null || $loc['lng'] === null) {
            return $loc + ['blurred' => false];
        }
        $meters = max(0, (int) config('web.provider_location_blur_meters', 150));
        if ($meters === 0) {
            return $loc + ['blurred' => false];
        }
        [$lat, $lng] = $this->blurDeterministic((int) $driver->id, $loc['lat'], $loc['lng'], $meters);
        return ['lat' => $lat, 'lng' => $lng, 'source' => $loc['source'], 'blurred' => true];
    }

    private function blurDeterministic(int $driverId, float $lat, float $lng, int $meters): array
    {
        $seed = crc32('provider-location-' . $driverId);
        $angle = (($seed % 360) / 360) * 2 * M_PI;
        $distance = (($seed % 1000) / 1000) * $meters;
        $dLat = ($distance * cos($angle)) / 111320;
        $dLng = ($distance * sin($angle)) / max(1, 111320 * cos(deg2rad($lat)));
        return [round($lat + $dLat, 7), round($lng + $dLng, 7)];
    }

    private function validLatLng($lat, $lng): bool
    {
        if ($lat === null || $lat === '' || $lng === null || $lng === '') return false;
        if (!is_numeric($lat) || !is_numeric($lng)) return false;
        $lat = (float) $lat; $lng = (float) $lng;
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    private function hasBaseLocation(Driver $driver): bool
    {
        return $this->validLatLng($driver->provider_service_lat ?? null, $driver->provider_service_lng ?? null);
    }

    private function asCarbon($value)
    {
        if ($value instanceof \Carbon\CarbonInterface) return $value;
        if (empty($value)) return null;
        try { return \Carbon\Carbon::parse($value); } catch (\Throwable $e) { return null; }
    }
}
