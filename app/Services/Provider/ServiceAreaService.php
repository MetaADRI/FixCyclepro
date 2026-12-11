<?php

namespace App\Services\Provider;

use App\Models\ServiceArea;
use App\Models\ServiceAreaNeighbourhood;
use Illuminate\Support\Facades\Schema;

class ServiceAreaService
{
    public function enabledAreas()
    {
        if (!Schema::hasTable('service_areas')) {
            return collect();
        }
        return ServiceArea::query()->where('is_enabled', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    public function findEnabledAreaForPoint(?float $lat, ?float $lng): ?ServiceArea
    {
        if ($lat === null || $lng === null || !$this->validLatLng($lat, $lng)) {
            return null;
        }
        foreach ($this->enabledAreas() as $area) {
            if ($this->pointInsideArea($lat, $lng, $area)) {
                return $area;
            }
        }
        return null;
    }

    public function pointInsideArea(float $lat, float $lng, ServiceArea $area): bool
    {
        $hasBox = $area->min_lat !== null && $area->max_lat !== null && $area->min_lng !== null && $area->max_lng !== null;
        if ($hasBox) {
            return $lat >= (float) $area->min_lat && $lat <= (float) $area->max_lat
                && $lng >= (float) $area->min_lng && $lng <= (float) $area->max_lng;
        }
        // fallback: center + max radius
        $distanceKm = $this->haversineKm($lat, $lng, (float) $area->center_lat, (float) $area->center_lng);
        return $distanceKm <= (float) ($area->max_radius_km ?: $area->default_radius_km ?: 10);
    }

    public function neighbourhoodsForArea(ServiceArea $area)
    {
        if (!Schema::hasTable('service_area_neighbourhoods')) {
            return collect();
        }
        return ServiceAreaNeighbourhood::query()
            ->where('service_area_id', $area->id)
            ->where('is_enabled', true)
            ->orderBy('sort_order')->orderBy('name')->get();
    }

    public function nearestNeighbourhood(ServiceArea $area, float $lat, float $lng): ?array
    {
        $best = null;
        foreach ($this->neighbourhoodsForArea($area) as $n) {
            $d = $this->haversineKm($lat, $lng, (float) $n->lat, (float) $n->lng);
            if ($best === null || $d < $best['distance_km']) {
                $best = ['id' => $n->id, 'name' => $n->name, 'lat' => (float)$n->lat, 'lng' => (float)$n->lng, 'distance_km' => round($d, 2)];
            }
        }
        return $best;
    }

    public function notInAreaMessage(): string
    {
        return "We're not in your area yet. FixCycle is currently available in selected areas only.";
    }

    public function canParticipateAt(?float $lat, ?float $lng): bool
    {
        if (!Schema::hasTable('service_areas')) {
            return true; // no area config yet
        }
        $enabled = $this->enabledAreas();
        if ($enabled->isEmpty()) {
            return true;
        }
        return $this->findEnabledAreaForPoint($lat, $lng) !== null;
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function validLatLng($lat, $lng): bool
    {
        if (!is_numeric($lat) || !is_numeric($lng)) return false;
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }
}
