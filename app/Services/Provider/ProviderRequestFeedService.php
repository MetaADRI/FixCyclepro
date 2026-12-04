<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderRequestFeedService
{
    public function feed(Driver $provider, int $limit = 50): array
    {
        if (!$this->canReceiveRequests($provider)) {
            return [];
        }

        $query = $this->baseQuery($provider);
        $this->applyCapabilityFilter($query, $provider);
        $this->applyGeoFilter($query, $provider);
        $this->excludeExistingBids($query, $provider);

        $bookings = $query->orderByDesc('bookings.created_at')->limit($limit)->get();

        return $bookings
            ->filter(fn (Booking $booking) => $this->matchesProvider($booking, $provider))
            ->map(fn (Booking $booking) => $this->payload($booking, $provider))
            ->sortBy('booking_type')
            ->values()
            ->all();
    }

    public function find(Driver $provider, int $bookingId): ?Booking
    {
        if (!$this->canReceiveRequests($provider)) {
            return null;
        }

        $hasBid = $this->hasBid($provider, $bookingId);
        $query = $this->baseQuery($provider)->where('bookings.id', $bookingId);

        if (!$hasBid) {
            $this->applyCapabilityFilter($query, $provider);
            $this->applyGeoFilter($query, $provider);
            $this->excludeExistingBids($query, $provider);
        }

        $booking = $query->first();
        if (!$booking) {
            return null;
        }
        if (!$hasBid && !$this->matchesProvider($booking, $provider)) {
            return null;
        }

        $booking->setAttribute('provider_has_bid', $hasBid);
        return $booking;
    }

    public function payload(Booking $booking, Driver $provider): array
    {
        $meta = $this->webMeta($booking);
        $scheduledAt = $this->scheduledAt($booking);
        $distance = $this->distanceFromProvider($booking, $provider);

        return [
            'id' => (int) $booking->id,
            'title' => $meta['category'] ?: 'Service request',
            'segment_id' => $booking->segment_id ? (int) $booking->segment_id : null,
            'service_type_id' => $booking->service_type_id ? (int) $booking->service_type_id : null,
            'pickup_location' => $booking->pickup_location,
            'drop_location' => $booking->drop_location,
            'description' => $booking->additional_notes,
            'budget' => $booking->estimate_bill !== null ? (float) $booking->estimate_bill : null,
            'urgency' => $meta['urgency'] ?? null,
            'photos' => array_values((array) ($meta['photos'] ?? [])),
            'booking_type' => (int) $booking->booking_type,
            'later_booking_date' => $booking->later_booking_date,
            'later_booking_time' => $booking->later_booking_time,
            'scheduled_at' => $scheduledAt->toIso8601String(),
            'scheduled_label' => $scheduledAt->format('D, d M Y H:i'),
            'created_at' => optional($booking->created_at)->toIso8601String(),
            'created_at_human' => optional($booking->created_at)->diffForHumans(),
            'distance_km' => $distance !== null ? round($distance, 1) : null,
            'has_bid' => (bool) ($booking->provider_has_bid ?? $this->hasBid($provider, (int) $booking->id)),
            'status' => ProviderJobStatus::legacyToProvider((int) $booking->booking_status),
        ];
    }

    private function baseQuery(Driver $provider)
    {
        $query = Booking::query()
            ->where('bookings.booking_status', ProviderJobStatus::REQUESTED)
            ->whereNull('bookings.driver_id');

        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->where('bookings.dispatch_mode', 'web_bid');
        }
        if ($provider->merchant_id) {
            $query->where('bookings.merchant_id', $provider->merchant_id);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function excludeExistingBids($query, Driver $provider): void
    {
        if (!Schema::hasTable('booking_request_drivers')) {
            return;
        }

        $query->whereNotExists(function ($sub) use ($provider) {
            $sub->select(DB::raw(1))
                ->from('booking_request_drivers')
                ->whereColumn('booking_request_drivers.booking_id', 'bookings.id')
                ->where('booking_request_drivers.driver_id', $provider->id);
        });
    }

    private function applyCapabilityFilter($query, Driver $provider): void
    {
        $hasSegments = Schema::hasTable('driver_segment');
        $hasServiceTypes = Schema::hasTable('driver_service_type');
        $hasOfferings = Schema::hasTable('provider_service_offerings');

        if (!$hasSegments && !$hasOfferings) {
            return;
        }

        $query->where(function ($segmentQuery) use ($provider, $hasSegments, $hasOfferings) {
            $segmentQuery->whereNull('bookings.segment_id');

            if ($hasSegments) {
                $segmentQuery->orWhereExists(function ($sub) use ($provider) {
                    $sub->select(DB::raw(1))
                        ->from('driver_segment')
                        ->whereColumn('driver_segment.segment_id', 'bookings.segment_id')
                        ->where('driver_segment.driver_id', $provider->id);
                });
            }
            if ($hasOfferings) {
                $segmentQuery->orWhereExists(function ($sub) use ($provider) {
                    $sub->select(DB::raw(1))
                        ->from('provider_service_offerings')
                        ->whereColumn('provider_service_offerings.segment_id', 'bookings.segment_id')
                        ->where('provider_service_offerings.driver_id', $provider->id)
                        ->where('provider_service_offerings.is_active', true);
                });
            }
        });

        if (!$hasServiceTypes && !$hasOfferings) {
            return;
        }

        $query->where(function ($serviceQuery) use ($provider, $hasServiceTypes, $hasOfferings) {
            $serviceQuery->whereNull('bookings.service_type_id');

            if ($hasServiceTypes) {
                $serviceQuery->orWhereExists(function ($sub) use ($provider) {
                    $sub->select(DB::raw(1))
                        ->from('driver_service_type')
                        ->whereColumn('driver_service_type.service_type_id', 'bookings.service_type_id')
                        ->where('driver_service_type.driver_id', $provider->id);
                });
            }
            if ($hasOfferings) {
                $serviceQuery->orWhereExists(function ($sub) use ($provider) {
                    $sub->select(DB::raw(1))
                        ->from('provider_service_offerings')
                        ->whereColumn('provider_service_offerings.service_type_id', 'bookings.service_type_id')
                        ->where('provider_service_offerings.driver_id', $provider->id)
                        ->where('provider_service_offerings.is_active', true);
                });
            }
        });
    }

    private function applyGeoFilter($query, Driver $provider): void
    {
        $coords = $this->providerCoords($provider);
        if (!$coords) {
            return;
        }

        [$lat, $lng, $radius] = $coords;
        $latDelta = $radius / 111.045;
        $lngDelta = $radius / (111.045 * max(cos(deg2rad($lat)), 0.01));

        $query->where(function ($geoQuery) use ($lat, $lng, $radius, $latDelta, $lngDelta, $provider) {
            $geoQuery->where(function ($inside) use ($lat, $lng, $latDelta, $lngDelta) {
                $inside->whereNotNull('bookings.pickup_latitude')
                    ->whereNotNull('bookings.pickup_longitude')
                    ->whereBetween('bookings.pickup_latitude', [$lat - $latDelta, $lat + $latDelta])
                    ->whereBetween('bookings.pickup_longitude', [$lng - $lngDelta, $lng + $lngDelta]);
            });

            if ($provider->country_area_id) {
                $geoQuery->orWhere(function ($area) use ($provider) {
                    $area->where(function ($missing) {
                        $missing->whereNull('bookings.pickup_latitude')
                            ->orWhereNull('bookings.pickup_longitude');
                    })->where('bookings.country_area_id', $provider->country_area_id);
                });
            }
        });
    }

    private function matchesProvider(Booking $booking, Driver $provider): bool
    {
        if (!$this->availableAt($provider, $this->scheduledAt($booking))) {
            return false;
        }

        $coords = $this->providerCoords($provider);
        if (!$coords) {
            return true;
        }

        [, , $radius] = $coords;
        $distance = $this->distanceFromProvider($booking, $provider);
        if ($distance === null) {
            return $provider->country_area_id
                && (int) $booking->country_area_id === (int) $provider->country_area_id;
        }

        return $distance <= $radius;
    }

    private function canReceiveRequests(Driver $provider): bool
    {
        return (bool) ($provider->provider_can_receive_requests ?? false)
            && (int) $provider->driver_admin_status === 1
            && (int) $provider->driver_delete !== 1;
    }

    private function providerCoords(Driver $provider): ?array
    {
        $lat = $provider->provider_service_lat;
        $lng = $provider->provider_service_lng;
        $radius = (float) ($provider->provider_service_radius_km ?? 0);
        if ($lat === null || $lng === null || $radius < 1 || $radius > 100) {
            return null;
        }
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return null;
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }
        return [$lat, $lng, $radius];
    }

    private function distanceFromProvider(Booking $booking, Driver $provider): ?float
    {
        $coords = $this->providerCoords($provider);
        if (!$coords) {
            return null;
        }
        if ($booking->pickup_latitude === null || $booking->pickup_longitude === null) {
            return null;
        }
        if (!is_numeric($booking->pickup_latitude) || !is_numeric($booking->pickup_longitude)) {
            return null;
        }

        return $this->distanceKm(
            (float) $coords[0],
            (float) $coords[1],
            (float) $booking->pickup_latitude,
            (float) $booking->pickup_longitude
        );
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function scheduledAt(Booking $booking): Carbon
    {
        $timezone = config('app.timezone');
        if (!empty($booking->later_booking_date)) {
            $time = !empty($booking->later_booking_time) ? $booking->later_booking_time : '09:00';
            try {
                return Carbon::parse($booking->later_booking_date . ' ' . $time, $timezone);
            } catch (\Throwable $e) {
                return now($timezone);
            }
        }

        return now($timezone);
    }

    private function availableAt(Driver $provider, Carbon $at): bool
    {
        $availability = $provider->provider_availability_json;
        if (is_string($availability)) {
            $availability = json_decode($availability, true);
        }
        if (!is_array($availability) || empty($availability)) {
            return true;
        }

        $slot = $availability[strtolower($at->format('l'))] ?? null;
        if (!is_array($slot)) {
            return true;
        }
        if (empty($slot['enabled'])) {
            return false;
        }

        $start = $slot['start'] ?? null;
        $end = $slot['end'] ?? null;
        if (!$start || !$end) {
            return true;
        }

        $time = $at->format('H:i');
        if ($start <= $end) {
            return $time >= $start && $time <= $end;
        }
        return $time >= $start || $time <= $end;
    }

    private function hasBid(Driver $provider, int $bookingId): bool
    {
        if (!Schema::hasTable('booking_request_drivers')) {
            return false;
        }

        return DB::table('booking_request_drivers')
            ->where('booking_id', $bookingId)
            ->where('driver_id', $provider->id)
            ->exists();
    }

    private function webMeta(Booking $booking): array
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return [];
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        return (array) ($raw['web_request'] ?? []);
    }
}
