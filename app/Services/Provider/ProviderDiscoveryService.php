<?php

namespace App\Services\Provider;

use App\Models\Driver;
use Illuminate\Support\Facades\Schema;

class ProviderDiscoveryService
{
    public function __construct(
        private ProviderPresenceService $presence,
        private ServiceAreaService $areas
    ) {}

    public function findActiveProviders(array $filters): array
    {
        $lat = isset($filters['lat']) ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) ? (float) $filters['lng'] : null;
        $radiusKm = max(1, min((float) ($filters['radius_km'] ?? 10), 50));
        $serviceTypeId = isset($filters['service_type_id']) ? (int) $filters['service_type_id'] : null;
        $segmentId = isset($filters['segment_id']) ? (int) $filters['segment_id'] : null;
        $includeOffline = !empty($filters['include_offline']);

        $area = $this->areas->findEnabledAreaForPoint($lat, $lng);
        if ($lat !== null && $lng !== null && Schema::hasTable('service_areas') && $this->areas->enabledAreas()->isNotEmpty() && !$area) {
            return ['area' => null, 'providers' => [], 'message' => $this->areas->notInAreaMessage()];
        }
        if ($area) {
            $radiusKm = min($radiusKm, (float) ($area->max_radius_km ?: 30));
        }

        $query = Driver::query()->where('driver_delete', null);
        if (Schema::hasColumn('drivers', 'provider_can_receive_requests')) {
            $query->where('provider_can_receive_requests', true);
        }
        if (!$includeOffline && Schema::hasColumn('drivers', 'is_active_now')) {
            $query->where('is_active_now', true);
        }

        // Bounding box prefilter on base coords (live coords refined in PHP for small active set).
        if ($lat !== null && $lng !== null) {
            $dLat = $radiusKm / 111;
            $dLng = $radiusKm / max(1, 111 * cos(deg2rad($lat)));
            $query->where(function ($q) use ($lat, $lng, $dLat, $dLng) {
                $q->where(function ($qq) use ($lat, $lng, $dLat, $dLng) {
                    $qq->whereNotNull('provider_service_lat')->whereNotNull('provider_service_lng')
                        ->whereBetween('provider_service_lat', [$lat - $dLat, $lat + $dLat])
                        ->whereBetween('provider_service_lng', [$lng - $dLng, $lng + $dLng]);
                })->orWhere(function ($qq) use ($lat, $lng, $dLat, $dLng) {
                    $qq->whereNotNull('live_lat')->whereNotNull('live_lng')
                        ->whereBetween('live_lat', [$lat - $dLat, $lat + $dLat])
                        ->whereBetween('live_lng', [$lng - $dLng, $lng + $dLng]);
                });
            });
        }

        $drivers = $query->limit(200)->get();
        $results = [];
        foreach ($drivers as $driver) {
            $this->presence->expireIfStale($driver);
            $driver->refresh();
            if (!$includeOffline && !($driver->is_active_now ?? false)) continue;
            $loc = $this->presence->effectiveLocation($driver);
            if ($lat !== null && $lng !== null) {
                if ($loc['lat'] === null || $loc['lng'] === null) continue;
                $distance = $this->areas->haversineKm($lat, $lng, $loc['lat'], $loc['lng']);
                if ($distance > $radiusKm) continue;
                if ($area && !$this->areas->pointInsideArea($loc['lat'], $loc['lng'], $area)) continue;
            } else {
                $distance = null;
            }

            $public = $this->presence->publicLocation($driver);
            $results[] = [
                'id' => $driver->id,
                'name' => trim(($driver->first_name ?? '') . ' ' . ($driver->last_name ?? '')),
                'rating' => (float) ($driver->rating ?? 0),
                'jobs_completed' => (int) ($driver->total_trips ?? 0),
                'distance_km' => $distance !== null ? round($distance, 2) : null,
                'lat' => $public['lat'],
                'lng' => $public['lng'],
                'location_blurred' => (bool) ($public['blurred'] ?? false),
                'is_active_now' => (bool) ($driver->is_active_now ?? false),
                'last_seen_at' => optional($driver->last_seen_at)->toIso8601String(),
                'service_radius_km' => $driver->provider_service_radius_km,
            ];
        }
        usort($results, fn($a,$b) => ($a['distance_km'] ?? 99999) <=> ($b['distance_km'] ?? 99999));
        return [
            'area' => $area ? ['id'=>$area->id,'name'=>$area->name,'slug'=>$area->slug,'center_lat'=>$area->center_lat,'center_lng'=>$area->center_lng,'default_radius_km'=>$area->default_radius_km,'max_radius_km'=>$area->max_radius_km] : null,
            'providers' => $results,
            'message' => null,
        ];
    }
}
