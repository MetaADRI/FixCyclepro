<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRating;
use App\Models\Driver;
use App\Models\Provider\ProviderPenalty;
use App\Models\Provider\ProviderReliabilityEvent;
use App\Models\Provider\ProviderReview;
use App\Models\User;
use App\Services\Web\WebEngagementNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderRatingService
{
    public function __construct(
        private ProviderCredibilityService $credibility,
        private WebEngagementNotificationService $notifications
    ) {
    }

    public function canRate(Booking $booking): bool
    {
        return $this->isDirect($booking)
            && in_array((int) $booking->booking_status, [ProviderJobStatus::COMPLETED, ProviderJobStatus::PARTIAL_ACCEPTED], true)
            && !$this->reviewForBooking($booking);
    }

    public function rate(Booking $booking, $user, array $data): ProviderReview
    {
        $this->assertOwner($booking, $user);
        $this->assertDirect($booking);

        if (!in_array((int) $booking->booking_status, [ProviderJobStatus::COMPLETED, ProviderJobStatus::PARTIAL_ACCEPTED], true)) {
            throw ValidationException::withMessages(['rating' => 'You can rate only after the job is completed.']);
        }
        if ($this->reviewForBooking($booking)) {
            throw ValidationException::withMessages(['rating' => 'You have already rated this engagement.']);
        }

        $rawRating = (int) ($data['rating'] ?? 0);
        if ($rawRating < 1 || $rawRating > 5) {
            throw ValidationException::withMessages(['rating' => 'Choose a rating between 1 and 5 stars.']);
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        $tags = $this->tags($data['tags'] ?? []);
        $lateMinutes = $this->lateMinutes($booking);
        $grace = max(0, (int) config('web.rating_late_grace_minutes', 15));
        $cap = max(1, (int) config('web.rating_late_cap_stars', 3));
        $wasCapped = $lateMinutes > $grace && $rawRating > $cap;
        $rating = $wasCapped ? $cap : $rawRating;
        $reasonRequiredMax = (int) config('web.rating_reason_required_max_stars', 3);

        if ($rating <= $reasonRequiredMax && $reason === '') {
            throw ValidationException::withMessages(['reason' => 'Tell the provider why you gave this rating.']);
        }

        $this->recordArrival($booking);

        $review = ProviderReview::create($this->reviewAttributes($booking, [
            'user_id' => $booking->user_id,
            'driver_id' => $booking->driver_id,
            'booking_id' => $booking->id,
            'rating' => $rating,
            'original_rating' => $rawRating,
            'review' => $reason !== ''
                ? $reason
                : ($wasCapped ? 'Rated lower because the provider arrived after the grace window.' : null),
            'rating_tags' => $tags,
            'source' => 'customer',
            'is_auto' => false,
            'is_visible' => true,
        ]));

        $this->syncBookingRating($booking, $rating, $review->review, (int) $review->id);
        $this->markEngagementMeta($booking, ['rated_at' => now()->toIso8601String()], 'rated');
        $this->credibility->recalculate((int) $booking->driver_id);

        $provider = Driver::find($booking->driver_id);
        $customer = User::find($booking->user_id);
        if ($provider) {
            $this->notifications->notifyProvider(
                $provider,
                $booking,
                'rating_received',
                'You received a new rating',
                'A customer rated your completed engagement ' . $rating . ' star(s).',
                ['rating' => $rating, 'booking_id' => $booking->id]
            );
        }
        if ($customer) {
            $this->notifications->notifyCustomer(
                $customer,
                $booking,
                'rating_submitted',
                'Thanks for your rating',
                'Your feedback helps keep the provider marketplace reliable.',
                ['rating' => $rating, 'booking_id' => $booking->id]
            );
        }

        return $review;
    }

    public function reply(Booking $booking, Driver $provider, string $reply): ?ProviderReview
    {
        if ((int) $booking->driver_id !== (int) $provider->id) {
            throw ValidationException::withMessages(['reply' => 'This review does not belong to you.']);
        }
        if (!Schema::hasTable('provider_reviews')) {
            return null;
        }

        $review = ProviderReview::where('booking_id', $booking->id)
            ->where('driver_id', $provider->id)
            ->latest('id')
            ->first();
        if (!$review) {
            throw ValidationException::withMessages(['reply' => 'There is no review to reply to.']);
        }

        $reply = trim($reply);
        if ($reply === '') {
            throw ValidationException::withMessages(['reply' => 'Write a reply before sending it.']);
        }
        if (mb_strlen($reply) > 1200) {
            throw ValidationException::withMessages(['reply' => 'Keep your reply under 1200 characters.']);
        }

        $review->provider_reply = $reply;
        $review->provider_replied_at = now();
        $review->save();

        $customer = User::find($booking->user_id);
        if ($customer) {
            $this->notifications->notifyCustomer(
                $customer,
                $booking,
                'rating_reply',
                'The provider replied to your rating',
                'Open the engagement to read the provider response.',
                ['booking_id' => $booking->id]
            );
        }

        return $review;
    }

    public function reviewForBooking(Booking $booking): ?array
    {
        if (!Schema::hasTable('provider_reviews')) {
            return null;
        }

        $review = ProviderReview::where('booking_id', $booking->id)->latest('id')->first();
        if (!$review) {
            return null;
        }

        return [
            'id' => (int) $review->id,
            'rating' => (int) $review->rating,
            'original_rating' => $review->original_rating !== null ? (int) $review->original_rating : null,
            'reason' => $review->review,
            'tags' => $review->rating_tags ?: [],
            'source' => $review->source ?? 'customer',
            'is_auto' => (bool) ($review->is_auto ?? false),
            'is_visible' => (bool) ($review->is_visible ?? true),
            'penalty_type' => $review->penalty_type ?? null,
            'provider_reply' => $review->provider_reply ?? null,
            'provider_replied_at' => $review->provider_replied_at ? $review->provider_replied_at->toIso8601String() : null,
            'created_at' => $review->created_at ? $review->created_at->toIso8601String() : null,
        ];
    }

    public function recordArrival(Booking $booking): void
    {
        $meta = $this->engagementMeta($booking);
        $arrival = $meta['arrival'] ?? null;
        if (!is_array($arrival) || empty($arrival['recorded_at'])) {
            return;
        }

        $minutes = $this->lateMinutes($booking);
        $grace = max(0, (int) config('web.rating_late_grace_minutes', 15));
        $type = $minutes > $grace ? 'late_arrival' : 'on_time_arrival';
        $this->recordEvent($booking->driver_id, $booking->id, $type, $minutes > $grace ? 2 : 0, $minutes, [
            'verified' => (bool) ($arrival['verified'] ?? false),
            'distance_meters' => $arrival['distance_meters'] ?? null,
        ]);
    }

    public function recordEvent(int $driverId, ?int $bookingId, string $type, int $severity = 0, ?int $minutes = null, array $meta = []): ProviderReliabilityEvent
    {
        return ProviderReliabilityEvent::firstOrCreate(
            ['booking_id' => $bookingId, 'event_type' => $type],
            [
                'driver_id' => $driverId,
                'severity' => $severity,
                'minutes_value' => $minutes,
                'meta_json' => $meta ?: null,
                'occurred_at' => now(),
                'is_active' => true,
            ]
        );
    }

    public function deactivateEvents(int $driverId, string $type, ?int $bookingId = null): int
    {
        if (!Schema::hasTable('provider_reliability_events')) {
            return 0;
        }

        $query = ProviderReliabilityEvent::where('driver_id', $driverId)
            ->where('event_type', $type)
            ->where('is_active', true);
        if ($bookingId !== null) {
            $query->where('booking_id', $bookingId);
        }

        return $query->update(['is_active' => false, 'reversed_at' => now()]);
    }

    public function lateMinutes(Booking $booking): int
    {
        $meta = $this->engagementMeta($booking);
        $arrivalAt = $this->parseDate($meta['arrival']['recorded_at'] ?? $meta['arrived_at'] ?? null);
        if (!$arrivalAt) {
            return 0;
        }

        $dueAt = $this->dueAt($booking, $meta);
        if (!$dueAt) {
            return 0;
        }

        $minutes = (int) floor(($arrivalAt->getTimestamp() - $dueAt->getTimestamp()) / 60);

        return max(0, $minutes);
    }

    public function createPenaltyReview(
        Driver $provider,
        Booking $booking,
        int $stars,
        string $type,
        string $reason,
        ?int $reportId = null
    ): ProviderPenalty {
        return DB::transaction(function () use ($provider, $booking, $stars, $type, $reason, $reportId) {
            $existing = Schema::hasTable('provider_reviews')
                ? ProviderReview::where('booking_id', $booking->id)->latest('id')->first()
                : null;

            $penalty = ProviderPenalty::create([
                'driver_id' => $provider->id,
                'booking_id' => $booking->id,
                'no_show_report_id' => $reportId,
                'review_id' => $existing ? $existing->id : null,
                'type' => $type,
                'stars' => $stars,
                'reason' => $reason,
                'status' => 'active',
            ]);

            if (!$existing && Schema::hasTable('provider_reviews')) {
                $review = ProviderReview::create($this->reviewAttributes($booking, [
                    'user_id' => $booking->user_id,
                    'driver_id' => $provider->id,
                    'booking_id' => $booking->id,
                    'rating' => $stars,
                    'original_rating' => $stars,
                    'review' => $reason,
                    'source' => 'penalty',
                    'penalty_type' => $type,
                    'penalty_id' => $penalty->id,
                    'penalty_applied_at' => now(),
                    'is_auto' => true,
                    'is_visible' => true,
                ]));
                $penalty->review_id = $review->id;
                $penalty->save();
                $this->syncBookingRating($booking, $stars, $reason, (int) $review->id);
            }

            $this->credibility->recalculate((int) $provider->id);

            return $penalty;
        });
    }

    public function reversePenaltyReview(ProviderPenalty $penalty, ?int $adminId = null, ?string $note = null): void
    {
        DB::transaction(function () use ($penalty, $adminId, $note) {
            if ($penalty->status !== 'reversed') {
                $penalty->status = 'reversed';
                $penalty->reversed_at = now();
                $penalty->reversed_by = $adminId;
                $penalty->reversal_note = $note;
                $penalty->save();
            }

            if ($penalty->review_id && Schema::hasTable('provider_reviews')) {
                $review = ProviderReview::find($penalty->review_id);
                if ($review && (string) ($review->source ?? '') === 'penalty') {
                    $review->is_visible = false;
                    $review->penalty_reversed_at = now();
                    $review->penalty_reversed_by = $adminId;
                    $review->save();
                    $this->clearBookingRating($penalty->booking_id, (int) $review->id);
                }
            }

            $this->deactivateEvents((int) $penalty->driver_id, 'no_show', $penalty->booking_id ? (int) $penalty->booking_id : null);
            $this->credibility->recalculate((int) $penalty->driver_id);
        });
    }

    private function reviewAttributes(Booking $booking, array $attributes): array
    {
        $columns = Schema::hasTable('provider_reviews') ? Schema::getColumnListing('provider_reviews') : [];
        $allowed = array_merge([
            'user_id', 'driver_id', 'booking_id', 'review', 'rating', 'is_visible',
        ], $columns);

        return array_intersect_key($attributes, array_flip($allowed));
    }

    private function syncBookingRating(Booking $booking, int $rating, ?string $comment, ?int $reviewId): void
    {
        if (!Schema::hasTable('booking_ratings')) {
            return;
        }

        $attributes = [
            'user_rating_points' => (string) $rating,
            'user_comment' => $comment,
        ];
        if (Schema::hasColumn('booking_ratings', 'provider_review_id')) {
            $attributes['provider_review_id'] = $reviewId;
        }

        BookingRating::updateOrCreate(['booking_id' => $booking->id], $attributes);
    }

    private function clearBookingRating(?int $bookingId, int $reviewId): void
    {
        if (!$bookingId || !Schema::hasTable('booking_ratings')) {
            return;
        }

        $query = BookingRating::where('booking_id', $bookingId);
        if (Schema::hasColumn('booking_ratings', 'provider_review_id')) {
            $query->where(function ($q) use ($reviewId) {
                $q->where('provider_review_id', $reviewId)->orWhereNull('provider_review_id');
            });
        }
        $query->update(['user_rating_points' => null, 'user_comment' => null]);
    }

    private function assertOwner(Booking $booking, $user): void
    {
        if (!$user || (int) $booking->user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['booking' => 'This engagement does not belong to you.']);
        }
    }

    private function assertDirect(Booking $booking): void
    {
        if (!$this->isDirect($booking)) {
            throw ValidationException::withMessages(['booking' => 'This action is only available for direct engagements.']);
        }
    }

    private function isDirect(Booking $booking): bool
    {
        return Schema::hasColumn('bookings', 'dispatch_mode')
            && (string) ($booking->dispatch_mode ?? '') === 'direct_engage';
    }

    private function tags($value): array
    {
        if (is_string($value)) {
            $value = $value !== '' ? explode(',', $value) : [];
        }
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(function ($tag) {
            return mb_substr(trim((string) $tag), 0, 40);
        }, $value))));
    }

    private function dueAt(Booking $booking, array $meta): ?Carbon
    {
        $webRequest = $this->webMeta($booking);
        $preferred = $this->parseDate($webRequest['preferred_time'] ?? null)
            ?: $this->parseDate($booking->later_booking_date ?? null);

        if ($preferred) {
            return $preferred;
        }

        $accepted = $this->parseDate($meta['accepted_at'] ?? null);
        if ($accepted) {
            $eta = max(1, (int) ($meta['eta_minutes'] ?? config('web.provider_default_job_duration_minutes', 60)));
            return $accepted->copy()->addMinutes($eta);
        }

        $created = $this->parseDate($booking->created_at ?? null);
        if ($created) {
            return $created->addMinutes(max(1, (int) config('web.provider_default_job_duration_minutes', 60)));
        }

        return null;
    }

    private function markEngagementMeta(Booking $booking, array $meta, ?string $substatus = null): void
    {
        if (Schema::hasColumn('bookings', 'provider_substatus') && $substatus !== null) {
            $booking->provider_substatus = $substatus;
        }
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            $booking->save();
            return;
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $raw['web_engagement'] = array_merge($this->engagementMeta($booking), $meta);
        $booking->additional_information = json_encode($raw);
        $booking->save();
    }

    private function engagementMeta(Booking $booking): array
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return [];
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_engagement'] ?? []);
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

    private function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
