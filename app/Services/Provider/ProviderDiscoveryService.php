<?php

namespace App\Services\Provider;

use App\Models\Driver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderDiscoveryService
{
    public function __construct(
        private ProviderPresenceService $presence,
        private ServiceAreaService $areas,
        private ProviderAvatarService $avatars
    ) {}

    public function findActiveProviders(array $filters): array
    {
        $lat = isset($filters['lat']) && $filters['lat'] !== '' ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) && $filters['lng'] !== '' ? (float) $filters['lng'] : null;
        $radiusKm = max(1, min((float) ($filters['radius_km'] ?? config('web.discovery_default_radius_km', 10)), (float) config('web.discovery_max_radius_km', 30)));
        $serviceTypeId = isset($filters['service_type_id']) && $filters['service_type_id'] !== '' ? (int) $filters['service_type_id'] : null;
        $segmentId = isset($filters['segment_id']) && $filters['segment_id'] !== '' ? (int) $filters['segment_id'] : null;
        $minRating = isset($filters['min_rating']) && $filters['min_rating'] !== '' ? (float) $filters['min_rating'] : null;
        $maxPrice = isset($filters['max_price']) && $filters['max_price'] !== '' ? (float) $filters['max_price'] : null;
        $rateType = isset($filters['rate_type']) && $filters['rate_type'] !== '' && $filters['rate_type'] !== 'any' ? (string) $filters['rate_type'] : null;
        $workType = isset($filters['work_type']) && $filters['work_type'] !== '' && $filters['work_type'] !== 'any' ? (string) $filters['work_type'] : null;
        $sort = $filters['sort'] ?? 'distance';
        $includeOffline = !empty($filters['include_offline']);

        $area = $this->areas->findEnabledAreaForPoint($lat, $lng);
        if ($lat !== null && $lng !== null && Schema::hasTable('service_areas') && $this->areas->enabledAreas()->isNotEmpty() && !$area) {
            return ['area' => null, 'providers' => [], 'message' => $this->areas->notInAreaMessage()];
        }
        if ($area) {
            $radiusKm = min($radiusKm, (float) ($area->max_radius_km ?: 30));
        }

        $query = Driver::query()->where(function($q){ $q->whereNull('driver_delete')->orWhere('driver_delete', 0); });
        if (Schema::hasColumn('drivers', 'provider_can_receive_requests')) {
            $query->where('provider_can_receive_requests', true);
        }
        if (!$includeOffline && Schema::hasColumn('drivers', 'is_active_now')) {
            $query->where('is_active_now', true);
        }
        if (Schema::hasColumn('drivers', 'is_suspended')) {
            $query->where(function ($q) {
                $q->whereNull('is_suspended')->orWhere('is_suspended', '<=', now());
            });
        }
        if ($segmentId && Schema::hasTable('driver_segment')) {
            $query->whereIn('id', function($q) use ($segmentId){ $q->select('driver_id')->from('driver_segment')->where('segment_id', $segmentId); });
        }
        if ($serviceTypeId && Schema::hasTable('driver_service_type')) {
            $query->whereIn('id', function($q) use ($serviceTypeId){ $q->select('driver_id')->from('driver_service_type')->where('service_type_id', $serviceTypeId); });
        }
        if ($rateType && (Schema::hasColumn('drivers', 'provider_rate_type') || Schema::hasTable('provider_service_offerings'))) {
            $query->where(function ($q) use ($rateType) {
                if (Schema::hasColumn('drivers', 'provider_rate_type')) {
                    $q->where('provider_rate_type', $rateType);
                }
                if (Schema::hasTable('provider_service_offerings')) {
                    $q->orWhereIn('id', function ($sub) use ($rateType) {
                        $unitColumn = Schema::hasColumn('provider_service_offerings', 'pricing_unit') ? 'pricing_unit' : 'pricing_mode';
                        $sub->select('driver_id')->from('provider_service_offerings')
                            ->where('is_active', true)
                            ->where($unitColumn, $rateType);
                    });
                }
            });
        }
        if ($workType && Schema::hasColumn('drivers', 'provider_work_types')) {
            $query->where(function ($q) use ($workType) {
                $q->where('provider_work_types', 'like', '%"' . $workType . '"%')
                    ->orWhere('provider_work_types', 'like', '%' . $workType . '%');
            });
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
        $reliabilityMeta = [];
        if (Schema::hasTable('provider_credibility_scores')) {
            $rows = DB::table('provider_credibility_scores')->whereIn('driver_id', $drivers->pluck('id')->all())->get(['driver_id','meta_json','completion_rate']);
            foreach ($rows as $row) {
                $meta = !empty($row->meta_json) ? (json_decode($row->meta_json, true) ?: []) : [];
                $reliabilityMeta[(int) $row->driver_id] = [
                    'level' => (int) ($meta['repeat_offender_level'] ?? 0),
                    'percent' => $meta['reliability_percent'] ?? ($row->completion_rate !== null ? (float) $row->completion_rate : null),
                ];
            }
        }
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

            $price = $this->priceForDriver($driver, $segmentId, $serviceTypeId);
            $rating = (float) ($driver->rating ?? 0);
            if ($minRating !== null && $rating < $minRating) continue;
            if ($maxPrice !== null && $price['from'] !== null && $price['from'] > $maxPrice) continue;
            if ($rateType && $price['unit'] && $price['unit'] !== $rateType) {
                $fallback = $this->driverLevelRate($driver);
                if (!$fallback || $fallback['type'] !== $rateType) continue;
            }

            $public = $this->presence->publicLocation($driver);
            $reviewCount = (int) ($driver->total_rating ?? 0);
            $jobs = (int) ($driver->total_trips ?? 0);
            $badge = $this->badgeFor($driver, $rating, $reviewCount, $jobs);
            $scoreMeta = $reliabilityMeta[(int) $driver->id] ?? ['level' => 0, 'percent' => null];
            $reliability = $driver->provider_reliability_score !== null
                ? (float) $driver->provider_reliability_score
                : ($scoreMeta['percent'] !== null ? (float) $scoreMeta['percent'] : null);
            $visibilityReduced = (int) ($scoreMeta['level'] ?? 0) >= 2;
            $name = trim(($driver->first_name ?? '') . ' ' . ($driver->last_name ?? ''));
            $photo = $driver->profile_image ? get_image($driver->profile_image,'driver',$driver->merchant_id) : null;
            $workTypes = $this->driverWorkTypes($driver);
            $results[] = [
                'id' => $driver->id,
                'name' => $name,
                'photo' => $photo,
                'avatar' => $this->avatars->avatarDataUri((int) $driver->id, $name),
                'marker_color' => $this->avatars->colorFor((int) $driver->id),
                'work_types' => $workTypes,
                'rate_type' => $price['unit'],
                'rate_display' => \App\Models\ProviderServiceOffering::formatRate($price['from'], $price['unit'], 'ZMW'),
                'rating' => $rating,
                'review_count' => $reviewCount,
                'jobs_completed' => $jobs,
                'distance_km' => $distance !== null ? round($distance, 2) : null,
                'lat' => $public['lat'],
                'lng' => $public['lng'],
                'location_blurred' => (bool) ($public['blurred'] ?? false),
                'is_active_now' => (bool) ($driver->is_active_now ?? false),
                'last_seen_at' => optional($driver->last_seen_at)->toIso8601String(),
                'service_radius_km' => $driver->provider_service_radius_km,
                'price_from' => $price['from'],
                'price_to' => $price['to'],
                'pricing_unit' => $price['unit'],
                'currency' => 'ZMW',
                'headline' => $price['headline'] ?: ($driver->provider_headline ?? null),
                'bio' => $driver->provider_bio ?? null,
                'badge' => $badge,
                'reliability' => $reliability,
                'reliability_percent' => $reliability,
                'visibility_reduced' => $visibilityReduced,
                'verified' => !empty($driver->provider_verified_badge) || ((int)($driver->driver_admin_status ?? 0) === 1),
                'member_since' => optional($driver->created_at)->format('M Y'),
            ];
        }
        usort($results, function($a,$b) use ($sort) {
            if ((bool) $a['visibility_reduced'] !== (bool) $b['visibility_reduced']) {
                return $a['visibility_reduced'] ? 1 : -1;
            }
            if ($sort === 'rating') return ($b['rating'] <=> $a['rating']) ?: (($a['distance_km'] ?? 99999) <=> ($b['distance_km'] ?? 99999));
            if ($sort === 'price') return (($a['price_from'] ?? 999999) <=> ($b['price_from'] ?? 999999)) ?: (($a['distance_km'] ?? 99999) <=> ($b['distance_km'] ?? 99999));
            return (($a['distance_km'] ?? 99999) <=> ($b['distance_km'] ?? 99999));
        });
        return [
            'area' => $area ? ['id'=>$area->id,'name'=>$area->name,'slug'=>$area->slug,'center_lat'=>$area->center_lat,'center_lng'=>$area->center_lng,'default_radius_km'=>$area->default_radius_km,'max_radius_km'=>$area->max_radius_km] : null,
            'providers' => $results,
            'message' => null,
        ];
    }

    private function badgeFor(Driver $driver, float $rating, int $reviewCount, int $jobs): ?string
    {
        $joined = $driver->created_at ?? null;
        $isNew = $joined && now()->diffInDays($joined) <= 30;
        if (!empty($driver->provider_verified_badge) || ((int)($driver->driver_admin_status ?? 0) === 1 && $rating >= 4.5 && $jobs >= 10)) return 'Trusted';
        if ($rating >= 4.7 && $reviewCount >= 10) return 'Top Rated';
        if ($isNew) return 'New';
        return null;
    }

    private function priceForDriver(Driver $driver, ?int $segmentId, ?int $serviceTypeId): array
    {
        $empty = ['from'=>null,'to'=>null,'unit'=>null,'headline'=>null];
        if (Schema::hasTable('provider_service_offerings')) {
            $q = \DB::table('provider_service_offerings')->where('driver_id', $driver->id)->where('is_active', true);
            if ($serviceTypeId) $q->where('service_type_id', $serviceTypeId);
            elseif ($segmentId) $q->where('segment_id', $segmentId);
            $fromColumn = Schema::hasColumn('provider_service_offerings', 'price_from') ? 'COALESCE(price_from, price_amount)' : 'price_amount';
            $row = $q->orderByRaw($fromColumn . ' asc')->first();
            if ($row) {
                $from = Schema::hasColumn('provider_service_offerings', 'price_from') ? ($row->price_from ?? $row->price_amount ?? null) : ($row->price_amount ?? null);
                $to = $row->price_to ?? null;
                $unit = (Schema::hasColumn('provider_service_offerings', 'pricing_unit') ? ($row->pricing_unit ?? null) : null)
                    ?: ($row->pricing_mode ?? null);
                if ($from === null || $unit === null) {
                    $fallback = $this->driverLevelRate($driver);
                    if ($from === null && $fallback) { $from = $fallback['amount']; $unit = $fallback['type']; }
                    elseif ($unit === null && $fallback) { $unit = $fallback['type']; }
                }
                return ['from'=>$from !== null ? (float)$from : null,'to'=>$to !== null ? (float)$to : null,'unit'=>$unit,'headline'=>$row->custom_service_name ?? null];
            }
        }
        $fallback = $this->driverLevelRate($driver);
        if ($fallback) {
            return ['from'=>(float) $fallback['amount'],'to'=>null,'unit'=>$fallback['type'],'headline'=>null];
        }
        return $empty;
    }

    private function driverLevelRate(Driver $driver): ?array
    {
        if (!Schema::hasColumn('drivers', 'provider_rate_type') || !Schema::hasColumn('drivers', 'provider_rate_amount')) {
            return null;
        }
        $type = $driver->provider_rate_type;
        $amount = $driver->provider_rate_amount;
        if (!$type || $amount === null || $amount === '') return null;
        return ['type' => (string) $type, 'amount' => (float) $amount];
    }

    private function driverWorkTypes(Driver $driver): array
    {
        if (!Schema::hasColumn('drivers', 'provider_work_types')) return [];
        $raw = $driver->provider_work_types;
        if (is_array($raw)) return array_values(array_filter($raw));
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? array_values(array_filter($decoded)) : array_values(array_filter(array_map('trim', explode(',', $raw))));
        }
        return [];
    }
}
