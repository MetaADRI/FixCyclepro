<?php

namespace App\Services\Provider;

use App\Models\Driver;
use App\Models\ProviderServiceOffering;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderProfileService
{
    public function __construct(private ServiceAreaService $areas) {}

    public function find(int $driverId): ?Driver
    {
        if (!Schema::hasTable('drivers')) return null;
        return Driver::query()->where('id', $driverId)->where(function($q){ $q->whereNull('driver_delete')->orWhere('driver_delete', 0); })->first();
    }

    public function build(Driver $driver, ?float $fromLat = null, ?float $fromLng = null): array
    {
        $loc = [ 'lat' => $driver->provider_service_lat ?? null, 'lng' => $driver->provider_service_lng ?? null ];
        $distance = null;
        if ($fromLat !== null && $fromLng !== null && $loc['lat'] !== null && $loc['lng'] !== null) {
            $distance = round($this->areas->haversineKm($fromLat, $fromLng, (float)$loc['lat'], (float)$loc['lng']), 2);
        }
        $area = ($loc['lat'] !== null && $loc['lng'] !== null) ? $this->areas->findEnabledAreaForPoint((float)$loc['lat'], (float)$loc['lng']) : null;
        $neighbourhood = $area ? $this->areas->nearestNeighbourhood($area, (float)$loc['lat'], (float)$loc['lng']) : null;

        $reviews = $this->reviews($driver->id);
        $distribution = [5=>0,4=>0,3=>0,2=>0,1=>0];
        foreach ($reviews as $r) { $k = (int)($r['rating'] ?? 0); if(isset($distribution[$k])) $distribution[$k]++; }
        $reviewCount = count($reviews);
        $avg = $reviewCount ? round(array_sum(array_column($reviews,'rating')) / $reviewCount, 2) : (float)($driver->rating ?? 0);
        $clientsServed = $this->clientsServedCount($driver->id);
        $completedJobs = $this->completedJobsCount($driver);
        $cred = $this->credibility($driver->id);
        $reliability = $this->reliability($cred, $driver);
        $services = $this->services($driver->id);

        $name = trim(($driver->first_name ?? '') . ' ' . ($driver->last_name ?? ''));
        $avatars = app(ProviderAvatarService::class);
        return [
            'id' => $driver->id,
            'name' => $name,
            'photo' => $driver->profile_image ? get_image($driver->profile_image,'driver',$driver->merchant_id) : null,
            'avatar' => $avatars->avatarDataUri((int) $driver->id, $name),
            'marker_color' => $avatars->colorFor((int) $driver->id),
            'work_types' => $this->workTypes($driver),
            'rate_type' => Schema::hasColumn('drivers','provider_rate_type') ? ($driver->provider_rate_type ?: null) : null,
            'rate_amount' => Schema::hasColumn('drivers','provider_rate_amount') ? ($driver->provider_rate_amount !== '' ? $driver->provider_rate_amount : null) : null,
            'rate_display' => ProviderServiceOffering::formatRate(
                Schema::hasColumn('drivers','provider_rate_amount') ? $driver->provider_rate_amount : null,
                Schema::hasColumn('drivers','provider_rate_type') ? $driver->provider_rate_type : null,
                'ZMW'
            ),
            'headline' => $driver->provider_headline ?? null,
            'bio' => $driver->provider_bio ?? null,
            'years_experience' => $driver->years_experience !== null && $driver->years_experience !== '' ? (int) $driver->years_experience : null,
            'skills' => $this->skills($driver),
            'credentials_notes' => $driver->provider_credentials_notes ?? null,
            'verified' => !empty($driver->provider_verified_badge) || ((int)($driver->driver_admin_status ?? 0) === 1),
            'badge' => $cred['badge'] ?? $driver->provider_verified_badge ?? null,
            'rating' => $avg,
            'review_count' => $reviewCount,
            'rating_distribution' => $distribution,
            'clients_served' => $clientsServed,
            'jobs_completed' => $completedJobs,
            'reliability_percent' => $reliability['percent'],
            'on_time_percent' => $reliability['on_time_percent'],
            'no_show_rate' => $reliability['no_show_rate'],
            'response_time_minutes' => $reliability['response_time_minutes'],
            'member_since' => optional($driver->created_at)->format('F Y'),
            'distance_km' => $distance,
            'neighbourhood' => $neighbourhood['name'] ?? null,
            'area' => $area->name ?? null,
            'languages' => $this->languages($driver),
            'services' => $services,
            'reviews' => $reviews,
        ];
    }

    private function reviews(int $driverId): array
    {
        if (!Schema::hasTable('provider_reviews')) return [];
        $columns = ['id','rating','review','created_at'];
        if (Schema::hasColumn('provider_reviews','provider_reply')) $columns[] = 'provider_reply';
        if (Schema::hasColumn('provider_reviews','provider_replied_at')) $columns[] = 'provider_replied_at';
        if (Schema::hasColumn('provider_reviews','rating_tags')) $columns[] = 'rating_tags';
        if (Schema::hasColumn('provider_reviews','source')) $columns[] = 'source';
        $rows = DB::table('provider_reviews')
            ->where('driver_id', $driverId)
            ->where(function($q){ $q->where('is_visible', true)->orWhereNull('is_visible'); })
            ->orderByDesc('id')->limit(50)->get($columns);
        return $rows->map(function ($r) {
            $tags = $r->rating_tags ?? null;
            $tags = is_string($tags) ? (json_decode($tags, true) ?: []) : (array) $tags;
            return [
                'id' => (int) $r->id,
                'rating' => (int) $r->rating,
                'text' => $r->review ?: null,
                'tags' => array_values(array_filter($tags)),
                'provider_reply' => $r->provider_reply ?? null,
                'provider_replied_at' => $r->provider_replied_at ? \Carbon\Carbon::parse($r->provider_replied_at)->format('M Y') : null,
                'source' => $r->source ?? 'customer',
                'author' => 'Verified customer',
                'created_at' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('M Y') : null,
            ];
        })->all();
    }

    private function clientsServedCount(int $driverId): int
    {
        if (Schema::hasTable('provider_reviews')) {
            $query = DB::table('provider_reviews')->where('driver_id', $driverId);
            $query->where(function ($q) { $q->where('is_visible', true)->orWhereNull('is_visible'); });
            return (int) $query->distinct('user_id')->count('user_id');
        }
        if (Schema::hasTable('bookings')) {
            $q = DB::table('bookings')->where('driver_id', $driverId);
            if (Schema::hasColumn('bookings','booking_status')) $q->whereIn('booking_status', [1005,1012,1016]);
            return (int) $q->distinct('user_id')->count('user_id');
        }
        return 0;
    }

    private function completedJobsCount(Driver $driver): int
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings','driver_id')) {
            $q = DB::table('bookings')->where('driver_id', $driver->id);
            if (Schema::hasColumn('bookings','booking_status')) $q->whereIn('booking_status', [1005,1012,1016]);
            $c = (int) $q->count();
            if ($c > 0) return $c;
        }
        return (int) ($driver->total_trips ?? 0);
    }

    private function credibility(int $driverId): array
    {
        if (!Schema::hasTable('provider_credibility_scores')) return [];
        $row = DB::table('provider_credibility_scores')->where('driver_id', $driverId)->first();
        if (!$row) return [];
        $meta = [];
        if (!empty($row->meta_json)) {
            $meta = is_string($row->meta_json) ? (json_decode($row->meta_json, true) ?: []) : (array)$row->meta_json;
        }
        return [
            'badge' => $row->badge ?? null,
            'completion_rate' => $row->completion_rate !== null ? (float)$row->completion_rate : null,
            'response_rate' => $row->response_rate !== null ? (float)$row->response_rate : null,
            'meta' => $meta,
        ];
    }

    private function reliability(array $cred, Driver $driver): array
    {
        $meta = $cred['meta'] ?? [];
        $onTime = $meta['on_time_percent'] ?? $meta['on_time_rate'] ?? null;
        $noShow = $meta['no_show_rate'] ?? null;
        $response = $meta['response_time_minutes'] ?? $meta['avg_response_minutes'] ?? null;
        $percent = $meta['reliability_percent'] ?? $cred['completion_rate'] ?? $driver->provider_reliability_score ?? null;
        if ($percent === null && $onTime !== null) $percent = (float)$onTime;
        return [
            'percent' => $percent !== null ? round((float)$percent, 1) : null,
            'on_time_percent' => $onTime !== null ? round((float)$onTime, 1) : null,
            'no_show_rate' => $noShow !== null ? round((float)$noShow, 1) : null,
            'response_time_minutes' => $response !== null ? (int)$response : null,
        ];
    }

    private function services(int $driverId): array
    {
        if (!Schema::hasTable('provider_service_offerings')) return [];
        $q = DB::table('provider_service_offerings as o')->where('o.driver_id',$driverId)
            ->where(function($q){ $q->where('o.is_active',true)->orWhereNull('o.is_active'); });
        $select = ['o.id','o.service_type_id','o.segment_id','o.custom_service_name','o.pricing_mode'];
        if (Schema::hasColumn('provider_service_offerings','price_amount')) $select[] = 'o.price_amount';
        else $select[] = DB::raw('null as price_amount');
        if (Schema::hasColumn('provider_service_offerings','currency')) $select[] = 'o.currency';
        else $select[] = DB::raw("null as currency");
        if (Schema::hasTable('service_types') && Schema::hasColumn('service_types','serviceName')) { $q->leftJoin('service_types as st','st.id','=','o.service_type_id'); $select[] = 'st.serviceName as service_name'; }
        else { $select[] = DB::raw("null as service_name"); }
        if (Schema::hasTable('segments')) { $q->leftJoin('segments as s','s.id','=','o.segment_id'); $select[] = 's.name as segment_name'; }
        else { $select[] = DB::raw("null as segment_name"); }
        $rows = $q->orderBy('o.id')->get($select);
        return $rows->map(function($r){
            $price = $r->price_amount !== null ? (float)$r->price_amount : null;
            return [
                'id' => (int)$r->id,
                'service_type_id' => $r->service_type_id !== null ? (int)$r->service_type_id : null,
                'segment_id' => $r->segment_id !== null ? (int)$r->segment_id : null,
                'name' => $r->service_name ?: ($r->custom_service_name ?: ($r->segment_name ?: 'Service')),
                'custom_service_name' => $r->custom_service_name ?: null,
                'price_from' => $price,
                'price_to' => null,
                'unit' => $r->pricing_mode ?: null,
                'currency' => $r->currency ?: 'ZMW',
            ];
        })->all();
    }

    private function skills(Driver $driver): array
    {
        $raw = $driver->provider_skills ?? null;
        if (is_array($raw)) return array_values(array_filter(array_map('trim', $raw)));
        if (!is_string($raw) || trim($raw) === '') return [];
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return array_values(array_filter(array_map('trim', $decoded)));
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    private function languages(Driver $driver): array
    {
        if (Schema::hasTable('driver_languages') && Schema::hasTable('languages')) {
            $names = DB::table('driver_languages as dl')
                ->join('languages as l','l.id','=','dl.language_id')
                ->where('dl.driver_id',$driver->id)
                ->pluck('l.name')->filter()->values()->all();
            if (!empty($names)) return $names;
        }
        $raw = $driver->languages_known ?? $driver->provider_languages ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) return array_values(array_filter($decoded));
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }
        if (is_array($raw)) return array_values(array_filter($raw));
        return [];
    }

    private function workTypes(Driver $driver): array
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
