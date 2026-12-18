<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Services\Web\WebEngagementNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderDashboardService
{
    public function __construct(
        private ProviderJobLifecycleService $jobs,
        private ProviderProfileService $profile,
        private ProviderCredibilityService $credibility,
        private ProviderRequestFeedService $requests,
        private ProviderReliabilityService $reliability,
        private WebEngagementNotificationService $notifications
    ) {
    }

    public function build(Driver $provider): array
    {
        $profile = $this->profile->build($provider);
        $score = $this->credibility->score((int) $provider->id);

        $activeBookings = $this->jobs->listForProvider($provider, 'active', 100);
        $pastBookings = $this->jobs->listForProvider($provider, 'past', 100);

        $newEngagementJobs = $activeBookings
            ->filter(fn (Booking $booking) => $this->isPendingDirectEngagement($booking))
            ->take(5)
            ->map(fn (Booking $booking) => $this->jobSummary($booking))
            ->values()
            ->all();

        $todayJobs = $this->jobs->listForDate($provider, now(config('app.timezone')), 50)
            ->map(fn (Booking $booking) => $this->jobSummary($booking))
            ->all();

        $clientHistory = $pastBookings
            ->map(fn (Booking $booking) => $this->historySummary($booking))
            ->filter(fn (array $item) => $item['customer_name'] !== null)
            ->sortByDesc('timestamp')
            ->take(25)
            ->values()
            ->all();

        $reviews = $profile['reviews'] ?? [];
        $latestReview = collect($reviews)->first(fn ($review) => !empty($review['text'])) ?: ($reviews[0] ?? null);
        $cases = $this->reliability->providerCases($provider, 25);
        $pendingReports = array_values(array_filter(
            $cases['reports'] ?? [],
            fn (array $report) => ($report['status'] ?? '') === 'pending' || !empty($report['can_respond'])
        ));

        $notifications = $this->notifications->providerNotifications($provider, 6);
        $unreadNotifications = $this->notifications->unreadProviderCount($provider);
        $availableRequests = count($this->requests->feed($provider, 100));

        $meta = $score['meta'] ?? [];

        return [
            'overall_rating' => $profile['rating'] ?? 0,
            'rating_distribution' => $profile['rating_distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
            'reviews_count' => $profile['review_count'] ?? 0,
            'latest_review' => $latestReview,
            'clients_served' => $profile['clients_served'] ?? 0,
            'completed_jobs' => $profile['jobs_completed'] ?? ($score['completed_jobs_count'] ?? 0),
            'reliability_percent' => $profile['reliability_percent'] ?? ($meta['reliability_percent'] ?? null),
            'on_time_percent' => $profile['on_time_percent'] ?? ($meta['on_time_percent'] ?? null),
            'no_show_rate' => $profile['no_show_rate'] ?? ($meta['no_show_rate'] ?? null),
            'response_time_minutes' => $profile['response_time_minutes'] ?? ($meta['response_time_minutes'] ?? null),
            'badge' => $profile['badge'] ?? ($score['badge'] ?? null),
            'new_engagement_requests' => count($newEngagementJobs),
            'new_engagement_jobs' => $newEngagementJobs,
            'available_requests' => $availableRequests,
            'unread_notifications' => $unreadNotifications,
            'notifications' => $notifications,
            'today_jobs' => $todayJobs,
            'client_history' => $clientHistory,
            'pending_no_show_reports' => $pendingReports,
            'earnings' => $this->earnings($provider),
        ];
    }

    private function isPendingDirectEngagement(Booking $booking): bool
    {
        return (int) $booking->booking_status === ProviderJobStatus::REQUESTED
            && $booking->getAttribute('dispatch_mode') === 'direct_engage';
    }

    private function jobSummary(Booking $booking): array
    {
        $payload = $this->jobs->payload($booking);

        return [
            'id' => (int) $payload['id'],
            'title' => $payload['title'],
            'status_label' => $payload['status_label'],
            'status_tone' => $payload['status_tone'],
            'scheduled_label' => $payload['scheduled_label'],
            'customer_name' => $payload['customer']['name'] ?? 'Customer',
            'is_direct_engagement' => (bool) ($payload['is_direct_engagement'] ?? false),
        ];
    }

    private function historySummary(Booking $booking): array
    {
        $payload = $this->jobs->payload($booking);
        $rating = is_array($payload['rating'] ?? null) ? $payload['rating'] : null;

        return [
            'id' => (int) $payload['id'],
            'customer_name' => $payload['customer']['name'] ?? null,
            'title' => $payload['title'],
            'date' => $payload['scheduled_label'],
            'status_label' => $payload['status_label'],
            'rating' => $rating['rating'] ?? null,
            'rating_reason' => $rating['reason'] ?? null,
            'timestamp' => $booking->created_at ? $booking->created_at->getTimestamp() : 0,
        ];
    }

    private function earnings(Driver $provider): array
    {
        $result = [
            'currency' => 'ZMW',
            'today' => 0.0,
            'week' => 0.0,
            'month' => 0.0,
            'total' => 0.0,
            'wallet_balance' => round((float) ($provider->wallet_money ?? 0), 2),
            'source' => 'none',
        ];

        if (!Schema::hasTable('bookings')) {
            return $result;
        }

        if (Schema::hasTable('booking_transactions') && Schema::hasColumn('booking_transactions', 'driver_earning')) {
            $transactions = DB::table('booking_transactions as t')
                ->join('bookings as b', 'b.id', '=', 't.booking_id')
                ->where('b.driver_id', $provider->id);
            if (Schema::hasColumn('booking_transactions', 'deleted_at')) {
                $transactions->whereNull('t.deleted_at');
            }

            $totals = $this->periodTotals($transactions, 't.created_at', 't.driver_earning');
            if ($totals['total'] > 0) {
                return array_merge($result, $totals, ['source' => 'transactions']);
            }
        }

        $amountColumn = Schema::hasColumn('bookings', 'final_amount_paid')
            ? 'final_amount_paid'
            : (Schema::hasColumn('bookings', 'estimate_bill') ? 'estimate_bill' : null);
        if ($amountColumn === null) {
            return $result;
        }

        $bookings = DB::table('bookings')->where('driver_id', $provider->id);
        if (Schema::hasColumn('bookings', 'booking_status')) {
            $bookings->whereIn('booking_status', [
                ProviderJobStatus::COMPLETED,
                ProviderJobStatus::PARTIAL_ACCEPTED,
                ProviderJobStatus::EXPIRED,
            ]);
        }

        return array_merge($result, $this->periodTotals($bookings, 'created_at', $amountColumn), ['source' => 'bookings']);
    }

    private function periodTotals($query, string $dateColumn, string $amountColumn): array
    {
        $now = now(config('app.timezone'));

        return [
            'today' => round((float) (clone $query)->whereDate($dateColumn, $now->toDateString())->sum($amountColumn), 2),
            'week' => round((float) (clone $query)->whereBetween($dateColumn, [
                $now->copy()->startOfWeek(),
                $now->copy()->endOfWeek(),
            ])->sum($amountColumn), 2),
            'month' => round((float) (clone $query)->whereBetween($dateColumn, [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])->sum($amountColumn), 2),
            'total' => round((float) (clone $query)->sum($amountColumn), 2),
        ];
    }
}
