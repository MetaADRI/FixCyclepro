<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Web\WebEngagementNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderJobLifecycleService
{
    public function __construct(
        private ProviderJobStateService $states,
        private WebEngagementNotificationService $notifications,
        private ServiceAreaService $areas,
        private ProviderRatingService $ratings,
        private ProviderReliabilityService $reliability
    ) {
    }

    public function listForProvider(Driver $provider, string $tab = 'active', int $limit = 50)
    {
        $query = $this->baseQuery($provider);

        if ($tab === 'past') {
            $query->whereIn('bookings.booking_status', ProviderJobStatus::terminal());
        } else {
            $query->whereNotIn('bookings.booking_status', ProviderJobStatus::terminal());
        }

        return $query->orderByDesc('bookings.id')->limit($limit)->get();
    }

    public function counts(Driver $provider): array
    {
        $base = $this->baseQuery($provider);

        return [
            'active' => (clone $base)->whereNotIn('bookings.booking_status', ProviderJobStatus::terminal())->count(),
            'past' => (clone $base)->whereIn('bookings.booking_status', ProviderJobStatus::terminal())->count(),
        ];
    }

    public function listForDate(Driver $provider, Carbon $date, int $limit = 50)
    {
        $query = $this->baseQuery($provider);
        $day = $date->toDateString();

        if (Schema::hasColumn('bookings', 'later_booking_date')) {
            $query->where(function ($q) use ($day) {
                $q->whereDate('bookings.later_booking_date', $day)
                    ->orWhere(function ($q2) use ($day) {
                        $q2->whereNull('bookings.later_booking_date')
                            ->whereDate('bookings.created_at', $day);
                    });
            });
        } else {
            $query->whereDate('bookings.created_at', $day);
        }

        return $query->orderBy('bookings.id')->limit($limit)->get();
    }

    public function findForProvider(Driver $provider, int $bookingId): ?Booking
    {
        return $this->baseQuery($provider)->where('bookings.id', $bookingId)->first();
    }

    public function transition(Driver $provider, Booking $booking, string $action, ?string $note = null, array $context = []): Booking
    {
        $booking = $this->findForProvider($provider, (int) $booking->id);
        if (!$booking) {
            throw ValidationException::withMessages(['job' => 'Job not found.']);
        }

        $current = (int) $booking->booking_status;
        if (in_array($current, ProviderJobStatus::terminal(), true)) {
            throw ValidationException::withMessages(['job' => 'This job is already closed.']);
        }

        $note = $note !== null ? trim($note) : null;
        $meta = [
            'actor_type' => 'provider',
            'actor_id' => $provider->id,
            'note' => $note ?: null,
            'meta' => $context,
        ];
        $direct = $this->isDirectEngagement($booking);

        if ($action === 'accept') {
            $this->assertDirect($direct);
            if ($current !== ProviderJobStatus::REQUESTED) {
                throw ValidationException::withMessages(['job' => 'This engagement is no longer waiting for a response.']);
            }
            $eta = $this->etaMinutes($context);
            $attributes = [];
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = ProviderJobStatus::PROVIDER_ACCEPTED;
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::ACCEPTED, $attributes, $meta);
            $this->writeEngagementMeta($booking, [
                'eta_minutes' => $eta,
                'accepted_at' => now()->toIso8601String(),
            ]);
            $this->notifyCustomerForEngagement(
                $booking,
                'direct_engagement_accepted',
                'Provider accepted your engagement',
                $this->providerName($provider) . ' accepted and will arrive in about ' . $eta . ' minutes.',
                ['booking_id' => $booking->id, 'eta_minutes' => $eta]
            );
            $this->reliability->recordResponse($booking, 'accepted');

            return $booking;
        }

        if ($action === 'decline') {
            $this->assertDirect($direct);
            if ($current !== ProviderJobStatus::REQUESTED) {
                throw ValidationException::withMessages(['job' => 'This engagement is no longer waiting for a response.']);
            }
            $attributes = [];
            if (Schema::hasColumn('bookings', 'cancel_reason_code')) {
                $attributes['cancel_reason_code'] = 'provider_declined_direct_engage';
            }
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = null;
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::DRIVER_CANCELLED, $attributes, $meta);
            $this->writeEngagementMeta($booking, [
                'declined_at' => now()->toIso8601String(),
                'decline_note' => $note,
            ]);
            $this->notifyCustomerForEngagement(
                $booking,
                'direct_engagement_declined',
                'Provider declined your engagement',
                $this->providerName($provider) . ' declined this engagement. Other shortlisted providers are suggested.',
                ['booking_id' => $booking->id, 'provider_id' => $provider->id]
            );
            $this->reliability->recordResponse($booking, 'declined');
            $this->reliability->recordCancellation($booking, $note);

            return $booking;
        }

        if ($action === 'on_the_way') {
            $this->assertDirect($direct);
            if ($current !== ProviderJobStatus::ACCEPTED) {
                throw ValidationException::withMessages(['job' => 'Mark the job on the way after accepting it.']);
            }
            $attributes = [];
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = ProviderJobStatus::PROVIDER_EN_ROUTE;
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::ACCEPTED, $attributes, $meta);
            $this->writeEngagementMeta($booking, ['on_the_way_at' => now()->toIso8601String()]);
            $this->notifyCustomerForEngagement(
                $booking,
                'direct_engagement_on_the_way',
                'Provider is on the way',
                $this->providerName($provider) . ' is on the way to your job location.',
                ['booking_id' => $booking->id]
            );

            return $booking;
        }

        if ($action === 'arrived') {
            if ($current !== ProviderJobStatus::ACCEPTED) {
                throw ValidationException::withMessages(['job' => 'Mark the job arrived only after it has been accepted.']);
            }
            $evidence = $direct ? $this->arrivalEvidence($booking, $context) : null;
            $attributes = [];
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = ProviderJobStatus::PROVIDER_ARRIVED;
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::ARRIVED, $attributes, $meta);
            $this->writeEngagementMeta($booking, [
                'arrived_at' => now()->toIso8601String(),
                'arrival' => $evidence,
            ]);
            if ($direct) {
                $this->notifyCustomerForEngagement(
                    $booking,
                    'direct_engagement_arrived',
                    'Provider has arrived',
                    $this->providerName($provider) . ' has arrived at the job location.',
                    ['booking_id' => $booking->id, 'arrival' => $evidence]
                );
            }
            $this->reliability->recordArrival($booking);

            return $booking;
        }

        if ($action === 'started') {
            if (!in_array($current, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED], true)) {
                throw ValidationException::withMessages(['job' => 'This job cannot be started from its current status.']);
            }
            $attributes = [];
            if (Schema::hasColumn('bookings', 'provider_substatus') && $direct) {
                $attributes['provider_substatus'] = ProviderJobStatus::PROVIDER_STARTED;
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::STARTED, $attributes, $meta);
            if ($direct) {
                $this->writeEngagementMeta($booking, ['started_at' => now()->toIso8601String()]);
                $this->notifyCustomerForEngagement(
                    $booking,
                    'direct_engagement_started',
                    'Job in progress',
                    $this->providerName($provider) . ' started the job.',
                    ['booking_id' => $booking->id]
                );
            }

            return $booking;
        }

        if ($action === 'completed') {
            if ($current !== ProviderJobStatus::STARTED) {
                throw ValidationException::withMessages(['job' => 'Start the job before marking it complete.']);
            }
            if ($this->isAwaitingConfirmation($booking)) {
                return $booking;
            }

            $attributes = [];
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION;
            }
            if (Schema::hasColumn('bookings', 'auto_confirm_at')) {
                $hours = max(1, (int) config('web.provider_auto_confirm_hours', 48));
                $attributes['auto_confirm_at'] = now()->addHours($hours);
            }
            $booking = $this->states->transition($booking, ProviderJobStatus::STARTED, $attributes, $meta);
            if ($direct) {
                $this->writeEngagementMeta($booking, ['completed_at' => now()->toIso8601String()]);
                $this->notifyCustomerForEngagement(
                    $booking,
                    'direct_engagement_completed',
                    'Job complete — please confirm',
                    $this->providerName($provider) . ' marked the job complete. Please confirm it.',
                    ['booking_id' => $booking->id]
                );
            }

            return $booking;
        }

        throw ValidationException::withMessages(['job' => 'Unknown job action.']);
    }

    public function cancel(Driver $provider, Booking $booking, ?string $note = null): Booking
    {
        $booking = $this->findForProvider($provider, (int) $booking->id);
        if (!$booking) {
            throw ValidationException::withMessages(['job' => 'Job not found.']);
        }

        $current = (int) $booking->booking_status;
        if (!in_array($current, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED, ProviderJobStatus::STARTED], true)) {
            throw ValidationException::withMessages(['job' => 'This job can no longer be cancelled.']);
        }
        if ($this->isAwaitingConfirmation($booking)) {
            throw ValidationException::withMessages(['job' => 'This job is waiting for customer confirmation and cannot be cancelled.']);
        }

        $attributes = [];
        if (Schema::hasColumn('bookings', 'cancel_reason_code')) {
            $attributes['cancel_reason_code'] = 'provider_cancelled_web';
        }
        if (Schema::hasColumn('bookings', 'provider_substatus')) {
            $attributes['provider_substatus'] = null;
        }
        if (Schema::hasColumn('bookings', 'auto_confirm_at')) {
            $attributes['auto_confirm_at'] = null;
        }

        $booking = $this->states->transition($booking, ProviderJobStatus::DRIVER_CANCELLED, $attributes, [
            'actor_type' => 'provider',
            'actor_id' => $provider->id,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);
        if ($this->isDirectEngagement($booking)) {
            $this->notifyCustomerForEngagement(
                $booking,
                'direct_engagement_cancelled',
                'Provider cancelled the job',
                $this->providerName($provider) . ' cancelled this engagement.',
                ['booking_id' => $booking->id]
            );
        }
        $this->reliability->recordCancellation($booking, $note);

        return $booking;
    }

    public function confirmCompletion(Booking $booking, ?int $customerId = null, bool $automatic = false): Booking
    {
        return DB::transaction(function () use ($booking, $customerId, $automatic) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->booking_status === ProviderJobStatus::COMPLETED) {
                return $locked;
            }

            if ($customerId !== null && (int) $locked->user_id !== (int) $customerId) {
                throw ValidationException::withMessages(['job' => 'Job not found.']);
            }

            if ((int) $locked->booking_status !== ProviderJobStatus::STARTED) {
                throw ValidationException::withMessages(['job' => 'This job is not ready for confirmation.']);
            }

            if (!empty($locked->customer_confirmed_at)) {
                return $locked;
            }

            if ($automatic) {
                $dueAt = $this->autoConfirmAt($locked);
                if (!$dueAt || $dueAt->isFuture()) {
                    throw ValidationException::withMessages(['job' => 'This job is not due for auto-confirmation yet.']);
                }
                if ((string) ($locked->dispute_status ?? '') === 'open') {
                    throw ValidationException::withMessages(['job' => 'This job has an open dispute.']);
                }
            } elseif (!$this->isAwaitingConfirmation($locked)) {
                throw ValidationException::withMessages(['job' => 'The provider has not marked this job complete yet.']);
            }

            $attributes = [];
            if (Schema::hasColumn('bookings', 'customer_confirmed_at')) {
                $attributes['customer_confirmed_at'] = now();
            }
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $attributes['provider_substatus'] = null;
            }
            if (Schema::hasColumn('bookings', 'auto_confirm_at')) {
                $attributes['auto_confirm_at'] = null;
            }

            $completed = $this->states->transition($locked, ProviderJobStatus::COMPLETED, $attributes, [
                'actor_type' => $automatic ? 'system' : 'customer',
                'actor_id' => $automatic ? null : $customerId,
                'note' => $automatic ? 'Auto-confirmed after the confirmation window.' : 'Customer confirmed job completion.',
            ]);
            if ($this->isDirectEngagement($completed)) {
                $provider = Driver::find($completed->driver_id);
                if ($provider) {
                    $this->notifications->notifyProvider(
                        $provider,
                        $completed,
                        'direct_engagement_confirmed',
                        'Customer confirmed completion',
                        'The customer confirmed the job as complete.',
                        ['booking_id' => $completed->id, 'status' => ProviderJobStatus::COMPLETED]
                    );
                }
            }
            $this->reliability->recordCompletion($completed);

            return $completed;
        });
    }

    public function autoConfirmDue(int $limit = 200): int
    {
        if (!Schema::hasColumn('bookings', 'auto_confirm_at') || !Schema::hasColumn('bookings', 'customer_confirmed_at')) {
            return 0;
        }

        $query = Booking::query()
            ->where('booking_status', ProviderJobStatus::STARTED)
            ->whereNotNull('auto_confirm_at')
            ->where('auto_confirm_at', '<=', now())
            ->whereNull('customer_confirmed_at');

        if (Schema::hasColumn('bookings', 'dispute_status')) {
            $query->where(function ($dispute) {
                $dispute->whereNull('dispute_status')->orWhere('dispute_status', '!=', 'open');
            });
        }

        $bookings = $query->orderBy('auto_confirm_at')->limit($limit)->get();
        $confirmed = 0;

        foreach ($bookings as $booking) {
            try {
                $this->confirmCompletion($booking, null, true);
                $confirmed++;
            } catch (ValidationException $e) {
                Log::warning('Provider job auto-confirmation skipped', [
                    'booking_id' => $booking->id,
                    'reason' => collect($e->errors())->flatten()->first(),
                ]);
            }
        }

        return $confirmed;
    }

    public function payload(Booking $booking): array
    {
        $status = (int) $booking->booking_status;
        $pending = $this->isAwaitingConfirmation($booking);
        $meta = $this->webMeta($booking);
        $engagement = $this->engagementMeta($booking);
        $direct = $this->isDirectEngagement($booking);

        return [
            'id' => (int) $booking->id,
            'reference' => $booking->merchant_booking_id,
            'title' => ($meta['category'] ?? null) ?: 'Service job',
            'status' => $status,
            'status_label' => $this->statusLabel($booking),
            'status_tone' => $this->statusTone($status, $pending),
            'is_direct_engagement' => $direct,
            'provider_substatus' => Schema::hasColumn('bookings', 'provider_substatus') ? ($booking->provider_substatus ?: null) : null,
            'eta_minutes' => $engagement['eta_minutes'] ?? null,
            'job_location' => $engagement['job_location'] ?? $booking->pickup_location,
            'job_latitude' => $engagement['job_latitude'] ?? $booking->pickup_latitude,
            'job_longitude' => $engagement['job_longitude'] ?? $booking->pickup_longitude,
            'arrival' => $engagement['arrival'] ?? null,
            'pickup_location' => $booking->pickup_location,
            'drop_location' => $booking->drop_location,
            'description' => $booking->additional_notes,
            'budget' => $booking->estimate_bill !== null ? (float) $booking->estimate_bill : null,
            'scheduled_label' => $this->scheduledAt($booking)->format('D, d M Y H:i'),
            'created_at_human' => optional($booking->created_at)->diffForHumans(),
            'customer' => $this->customer($booking),
            'is_awaiting_confirmation' => $pending,
            'customer_confirmed_at' => $this->dateString($booking->customer_confirmed_at ?? null),
            'auto_confirm_at' => $this->dateString($booking->auto_confirm_at ?? null),
            'dispute_status' => $booking->dispute_status ?? null,
            'allowed_actions' => $this->allowedActions($booking),
            'history' => $this->history($booking),
            'rating' => $direct ? $this->ratings->reviewForBooking($booking) : null,
            'no_show_report' => $direct ? $this->reliability->reportForBooking($booking) : null,
        ];
    }

    private function baseQuery(Driver $provider): Builder
    {
        $query = Booking::query()->where('bookings.driver_id', $provider->id);

        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->whereIn('bookings.dispatch_mode', ['web_bid', 'direct_engage']);
        }
        if ($provider->merchant_id) {
            $query->where('bookings.merchant_id', $provider->merchant_id);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function isAwaitingConfirmation(Booking $booking): bool
    {
        if (!Schema::hasColumn('bookings', 'provider_substatus') || !Schema::hasColumn('bookings', 'customer_confirmed_at')) {
            return false;
        }

        return (string) ($booking->provider_substatus ?? '') === ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION
            && empty($booking->customer_confirmed_at)
            && (int) $booking->booking_status === ProviderJobStatus::STARTED;
    }

    private function allowedActions(Booking $booking): array
    {
        $status = (int) $booking->booking_status;
        if (in_array($status, ProviderJobStatus::terminal(), true)) {
            return [];
        }

        if ($this->isDirectEngagement($booking)) {
            $actions = [];
            if ($status === ProviderJobStatus::REQUESTED) {
                $actions[] = 'accept';
                $actions[] = 'decline';
            }
            if ($status === ProviderJobStatus::ACCEPTED) {
                $actions[] = 'on_the_way';
                $actions[] = 'arrived';
                $actions[] = 'started';
            }
            if ($status === ProviderJobStatus::ARRIVED) {
                $actions[] = 'started';
            }
            if ($status === ProviderJobStatus::STARTED && !$this->isAwaitingConfirmation($booking)) {
                $actions[] = 'completed';
            }
            if (in_array($status, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED, ProviderJobStatus::STARTED], true)
                && !$this->isAwaitingConfirmation($booking)) {
                $actions[] = 'cancelled';
            }

            return $actions;
        }

        $actions = [];
        if ($status === ProviderJobStatus::ACCEPTED) {
            $actions[] = 'arrived';
        }
        if (in_array($status, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED], true)) {
            $actions[] = 'started';
        }
        if ($status === ProviderJobStatus::STARTED && !$this->isAwaitingConfirmation($booking)) {
            $actions[] = 'completed';
        }
        if (in_array($status, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED, ProviderJobStatus::STARTED], true)
            && !$this->isAwaitingConfirmation($booking)) {
            $actions[] = 'cancelled';
        }

        return $actions;
    }

    private function statusLabel(Booking $booking): string
    {
        if ($this->isAwaitingConfirmation($booking)) {
            return 'Awaiting customer confirmation';
        }
        if ($this->isDirectEngagement($booking)) {
            $status = (int) $booking->booking_status;
            $substatus = Schema::hasColumn('bookings', 'provider_substatus') ? (string) ($booking->provider_substatus ?? '') : '';
            if ($status === ProviderJobStatus::REQUESTED) {
                return 'Engaged';
            }
            if ($status === ProviderJobStatus::ACCEPTED && $substatus === ProviderJobStatus::PROVIDER_EN_ROUTE) {
                return 'On the way';
            }
            if ($status === ProviderJobStatus::DRIVER_CANCELLED) {
                return 'Declined by you';
            }
        }

        $providerStatus = ProviderJobStatus::legacyToProvider((int) $booking->booking_status);
        $labels = [
            ProviderJobStatus::PROVIDER_OFFERED => 'Offered',
            ProviderJobStatus::PROVIDER_REQUESTED => 'Requested',
            ProviderJobStatus::PROVIDER_ACCEPTED => 'Accepted',
            ProviderJobStatus::PROVIDER_EN_ROUTE => 'On the way',
            ProviderJobStatus::PROVIDER_ARRIVED => 'Arrived',
            ProviderJobStatus::PROVIDER_STARTED => 'In progress',
            ProviderJobStatus::PROVIDER_COMPLETED => 'Completed',
            ProviderJobStatus::PROVIDER_CANCELLED_BY_CUSTOMER => 'Cancelled by customer',
            ProviderJobStatus::PROVIDER_CANCELLED_BY_PROVIDER => 'Cancelled by you',
            ProviderJobStatus::PROVIDER_CANCELLED_BY_ADMIN => 'Cancelled by admin',
            ProviderJobStatus::PROVIDER_EXPIRED => 'Expired',
        ];

        return $labels[$providerStatus] ?? ucwords(str_replace('_', ' ', $providerStatus));
    }

    private function statusTone(int $status, bool $pending): string
    {
        if ($pending) {
            return 'bg-amber-50 text-amber-700';
        }
        if ($status === ProviderJobStatus::COMPLETED) {
            return 'bg-green-50 text-green-700';
        }
        if (in_array($status, [ProviderJobStatus::USER_CANCELLED, ProviderJobStatus::DRIVER_CANCELLED, ProviderJobStatus::ADMIN_CANCELLED, ProviderJobStatus::EXPIRED, ProviderJobStatus::AUTO_EXPIRED], true)) {
            return 'bg-slate-100 text-slate-600';
        }

        return 'bg-brand-50 text-brand-700';
    }

    private function scheduledAt(Booking $booking): Carbon
    {
        $timezone = config('app.timezone');
        if (!empty($booking->later_booking_date)) {
            $time = !empty($booking->later_booking_time) ? $booking->later_booking_time : '09:00';
            try {
                return Carbon::parse($booking->later_booking_date . ' ' . $time, $timezone);
            } catch (\Throwable $e) {
            }
        }

        return $booking->created_at ? Carbon::parse($booking->created_at, $timezone) : now($timezone);
    }

    private function autoConfirmAt(Booking $booking): ?Carbon
    {
        if (empty($booking->auto_confirm_at)) {
            return null;
        }

        try {
            return Carbon::parse($booking->auto_confirm_at);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function dateString($value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    private function customer(Booking $booking): ?array
    {
        if (empty($booking->user_id) || !Schema::hasTable('users')) {
            return null;
        }

        $user = User::find($booking->user_id);
        if (!$user) {
            return null;
        }

        $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if ($name === '') {
            $name = $user->UserName ?? 'Customer';
        }

        return [
            'name' => $name,
            'phone' => $user->UserPhone ?? $user->phoneNumber ?? null,
        ];
    }

    private function history(Booking $booking): array
    {
        if (!Schema::hasTable('provider_job_status_histories')) {
            return [];
        }

        return DB::table('provider_job_status_histories')
            ->where('booking_id', $booking->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function ($row) {
                $status = $row->to_status !== null ? (int) $row->to_status : null;
                return [
                    'status' => $status,
                    'label' => $status !== null ? $this->statusLabelForCode($status) : 'Updated',
                    'actor_type' => $row->actor_type,
                    'note' => $row->note,
                    'occurred_at' => $this->dateString($row->occurred_at ?? $row->created_at ?? null),
                ];
            })
            ->all();
    }

    private function statusLabelForCode(int $status): string
    {
        $providerStatus = ProviderJobStatus::legacyToProvider($status);
        return ucwords(str_replace('_', ' ', $providerStatus));
    }

    private function assertDirect(bool $direct): void
    {
        if (!$direct) {
            throw ValidationException::withMessages(['job' => 'This action is only available for direct engagements.']);
        }
    }

    private function isDirectEngagement(Booking $booking): bool
    {
        return Schema::hasColumn('bookings', 'dispatch_mode')
            && (string) ($booking->dispatch_mode ?? '') === 'direct_engage';
    }

    private function etaMinutes(array $context): int
    {
        $max = max(1, (int) config('web.engagement_eta_max_minutes', 240));
        $eta = (int) ($context['eta_minutes'] ?? 0);
        if ($eta <= 0 || $eta > $max) {
            throw ValidationException::withMessages([
                'eta_minutes' => 'Provide an ETA between 1 and ' . $max . ' minutes.',
            ]);
        }

        return $eta;
    }

    private function arrivalEvidence(Booking $booking, array $context): array
    {
        $lat = $this->numericOrNull($context['lat'] ?? $context['latitude'] ?? null);
        $lng = $this->numericOrNull($context['lng'] ?? $context['longitude'] ?? null);
        if ($lat === null || $lng === null) {
            throw ValidationException::withMessages([
                'location' => 'Share your GPS location to confirm arrival.',
            ]);
        }

        $engagement = $this->engagementMeta($booking);
        $jobLat = $this->numericOrNull($engagement['job_latitude'] ?? $booking->pickup_latitude ?? null);
        $jobLng = $this->numericOrNull($engagement['job_longitude'] ?? $booking->pickup_longitude ?? null);
        $radius = max(1, (int) config('web.engagement_arrival_radius_meters', 300));
        $distance = null;
        if ($jobLat !== null && $jobLng !== null) {
            $distance = round($this->areas->haversineKm($lat, $lng, $jobLat, $jobLng) * 1000, 1);
        }

        return [
            'latitude' => $lat,
            'longitude' => $lng,
            'job_latitude' => $jobLat,
            'job_longitude' => $jobLng,
            'distance_meters' => $distance,
            'radius_meters' => $radius,
            'verified' => $distance !== null && $distance <= $radius,
            'recorded_at' => now()->toIso8601String(),
        ];
    }

    private function numericOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function notifyCustomerForEngagement(Booking $booking, string $type, string $title, string $body, array $data = []): void
    {
        $customer = User::find($booking->user_id);
        if (!$customer) {
            return;
        }

        $this->notifications->notifyCustomer($customer, $booking, $type, $title, $body, $data);
    }

    private function providerName(Driver $provider): string
    {
        $name = trim(($provider->first_name ?? '') . ' ' . ($provider->last_name ?? ''));

        return $name !== '' ? $name : 'The provider';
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

    private function writeEngagementMeta(Booking $booking, array $meta): void
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return;
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $raw['web_engagement'] = array_merge($this->engagementMeta($booking), $meta);
        $booking->additional_information = json_encode($raw);
        $booking->save();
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
