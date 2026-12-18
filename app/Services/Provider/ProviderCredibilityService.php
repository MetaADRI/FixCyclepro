<?php

namespace App\Services\Provider;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderCredibilityService
{
    public function recalculate(int $driverId): array
    {
        if (!Schema::hasTable('provider_credibility_scores')) {
            return [];
        }

        $previous = DB::table('provider_credibility_scores')->where('driver_id', $driverId)->first();
        $previousMeta = $this->decode($previous->meta_json ?? null);

        $ratings = [];
        if (Schema::hasTable('provider_reviews')) {
            $query = DB::table('provider_reviews')->where('driver_id', $driverId);
            $query->where(function ($q) {
                $q->where('is_visible', true)->orWhereNull('is_visible');
            });
            if (Schema::hasColumn('provider_reviews', 'source')) {
                $query->where(function ($q) {
                    $q->whereNull('source')->orWhere('source', 'customer')->orWhere('source', 'penalty')->orWhere('source', 'no_show_penalty');
                });
            }
            $ratings = $query->pluck('rating')->map(fn ($value) => (float) $value)->all();
        }

        $ratingsCount = count($ratings);
        $average = $ratingsCount ? round(array_sum($ratings) / $ratingsCount, 2) : 0.0;
        $prior = max(0, (float) config('web.credibility_bayesian_prior', 5));
        $mean = (float) config('web.credibility_bayesian_mean', 4.2);
        $bayesian = $ratingsCount ? round((($ratingsCount * $average) + ($prior * $mean)) / ($ratingsCount + $prior), 2) : 0.0;

        $completed = $this->bookingCount($driverId, [1005, 1012, 1016]);
        $cancelled = $this->bookingCount($driverId, [1007]);
        $events = $this->events($driverId);

        $onTime = $events['on_time_arrival'] ?? 0;
        $late = $events['late_arrival'] ?? 0;
        $noShow = $events['no_show'] ?? 0;
        $excused = $events['excused_cancellation'] ?? 0;
        $lateCancel = $events['late_cancellation'] ?? 0;
        $responseCount = $events['provider_response_count'] ?? 0;
        $responseMinutes = $events['provider_response_minutes'] ?? 0;
        $avgResponse = $responseCount ? (int) round($responseMinutes / $responseCount) : null;
        $target = max(1, (int) config('web.credibility_response_target_minutes', 60));
        $responseRate = $responseCount ? (int) round(100 * ($events['provider_response_on_target'] ?? 0) / $responseCount) : 0;

        $arrivals = $onTime + $late;
        $onTimePercent = $arrivals ? round(100 * $onTime / $arrivals, 1) : null;
        $attempts = $completed + $noShow;
        $noShowRate = $attempts ? round(100 * $noShow / $attempts, 1) : 0.0;
        $completionRate = $attempts ? round(100 * $completed / $attempts, 1) : 0.0;
        $reliability = max(0, min(100, round($completionRate - ($noShowRate * 0.25), 1)));
        $cancellations = max($cancelled, $excused + $lateCancel);

        $repeatWindow = max(1, (int) config('web.repeat_offender_window_days', 30));
        $repeatNoShow = 0;
        if (Schema::hasTable('provider_reliability_events')) {
            $repeatNoShow = (int) DB::table('provider_reliability_events')
                ->where('driver_id', $driverId)
                ->where('event_type', 'no_show')
                ->where('is_active', true)
                ->whereNotNull('occurred_at')
                ->where('occurred_at', '>=', now()->subDays($repeatWindow))
                ->count();
        }

        $meta = [
            'on_time_percent' => $onTimePercent,
            'no_show_rate' => $noShowRate,
            'reliability_percent' => $reliability,
            'response_time_minutes' => $avgResponse,
            'response_target_minutes' => $target,
            'on_time_count' => $onTime,
            'late_arrival_count' => $late,
            'no_show_count' => $noShow,
            'cancellation_count' => $cancellations,
            'excused_cancellation_count' => $excused,
            'late_cancellation_count' => $lateCancel,
            'repeat_no_show_count' => $repeatNoShow,
            'repeat_offender_level' => (int) ($previousMeta['repeat_offender_level'] ?? 0),
            'suspension_set_by_reliability' => (bool) ($previousMeta['suspension_set_by_reliability'] ?? false),
            'suspension_until' => $previousMeta['suspension_until'] ?? null,
        ];

        $badge = null;
        if ($bayesian >= 4.5 && $ratingsCount >= 10) {
            $badge = 'Top Rated';
        } elseif ($bayesian >= 4.2 && $reliability >= 90) {
            $badge = 'Trusted';
        }

        DB::table('provider_credibility_scores')->updateOrInsert(
            ['driver_id' => $driverId],
            [
                'average_rating' => $average,
                'bayesian_rating' => $bayesian,
                'ratings_count' => $ratingsCount,
                'completed_jobs_count' => $completed,
                'cancelled_jobs_count' => $cancellations,
                'completion_rate' => $completionRate,
                'response_rate' => $responseRate,
                'badge' => $badge,
                'meta_json' => json_encode($meta),
                'last_calculated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->updateDriver($driverId, $ratingsCount ? $average : null, $ratingsCount, $reliability);

        return [
            'average_rating' => $average,
            'bayesian_rating' => $bayesian,
            'ratings_count' => $ratingsCount,
            'completion_rate' => $completionRate,
            'response_rate' => $responseRate,
            'meta' => $meta,
            'badge' => $badge,
        ];
    }

    public function score(int $driverId): array
    {
        if (!Schema::hasTable('provider_credibility_scores')) {
            return [];
        }

        $row = DB::table('provider_credibility_scores')->where('driver_id', $driverId)->first();
        if (!$row) {
            return [];
        }

        return [
            'average_rating' => $row->average_rating !== null ? (float) $row->average_rating : null,
            'bayesian_rating' => $row->bayesian_rating !== null ? (float) $row->bayesian_rating : null,
            'ratings_count' => (int) ($row->ratings_count ?? 0),
            'completion_rate' => $row->completion_rate !== null ? (float) $row->completion_rate : null,
            'response_rate' => (int) ($row->response_rate ?? 0),
            'badge' => $row->badge ?? null,
            'meta' => $this->decode($row->meta_json ?? null),
        ];
    }

    private function bookingCount(int $driverId, array $statuses): int
    {
        if (!Schema::hasTable('bookings') || !Schema::hasColumn('bookings', 'driver_id')) {
            return 0;
        }

        $query = DB::table('bookings')->where('driver_id', $driverId);
        if (Schema::hasColumn('bookings', 'booking_status')) {
            $query->whereIn('booking_status', $statuses);
        }

        return (int) $query->count();
    }

    private function events(int $driverId): array
    {
        $result = [
            'on_time_arrival' => 0,
            'late_arrival' => 0,
            'no_show' => 0,
            'excused_cancellation' => 0,
            'late_cancellation' => 0,
            'provider_response_count' => 0,
            'provider_response_minutes' => 0,
            'provider_response_on_target' => 0,
        ];

        if (!Schema::hasTable('provider_reliability_events')) {
            return $result;
        }

        $rows = DB::table('provider_reliability_events')
            ->where('driver_id', $driverId)
            ->where('is_active', true)
            ->get(['event_type', 'minutes_value', 'meta_json']);

        $target = max(1, (int) config('web.credibility_response_target_minutes', 60));
        foreach ($rows as $row) {
            $type = (string) $row->event_type;
            if (array_key_exists($type, $result) && !str_starts_with($type, 'provider_response_')) {
                $result[$type]++;
            }
            if ($type === 'provider_response') {
                $minutes = max(0, (int) ($row->minutes_value ?? 0));
                $result['provider_response_count']++;
                $result['provider_response_minutes'] += $minutes;
                if ($minutes <= $target) {
                    $result['provider_response_on_target']++;
                }
            }
        }

        return $result;
    }

    private function updateDriver(int $driverId, ?float $rating, int $reviewCount, float $reliability): void
    {
        if (!Schema::hasTable('drivers')) {
            return;
        }

        $attributes = [];
        if (Schema::hasColumn('drivers', 'rating') && $rating !== null) {
            $attributes['rating'] = $rating;
        }
        if (Schema::hasColumn('drivers', 'total_rating')) {
            $attributes['total_rating'] = $reviewCount;
        }
        if (Schema::hasColumn('drivers', 'provider_reliability_score')) {
            $attributes['provider_reliability_score'] = $reliability;
        }

        if (!empty($attributes)) {
            DB::table('drivers')->where('id', $driverId)->update($attributes);
        }
    }

    private function decode($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (empty($value)) {
            return [];
        }

        return json_decode((string) $value, true) ?: [];
    }
}
