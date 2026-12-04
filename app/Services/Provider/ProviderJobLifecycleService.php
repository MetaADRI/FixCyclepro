<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderJobLifecycleService
{
    public function __construct(private ProviderJobStateService $states)
    {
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

    public function findForProvider(Driver $provider, int $bookingId): ?Booking
    {
        return $this->baseQuery($provider)->where('bookings.id', $bookingId)->first();
    }

    public function transition(Driver $provider, Booking $booking, string $action, ?string $note = null): Booking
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
        ];

        if ($action === 'arrived') {
            if ($current !== ProviderJobStatus::ACCEPTED) {
                throw ValidationException::withMessages(['job' => 'Mark the job arrived only after it has been accepted.']);
            }
            return $this->states->transition($booking, ProviderJobStatus::ARRIVED, [], $meta);
        }

        if ($action === 'started') {
            if (!in_array($current, [ProviderJobStatus::ACCEPTED, ProviderJobStatus::ARRIVED], true)) {
                throw ValidationException::withMessages(['job' => 'This job cannot be started from its current status.']);
            }
            return $this->states->transition($booking, ProviderJobStatus::STARTED, [], $meta);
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

            return $this->states->transition($booking, ProviderJobStatus::STARTED, $attributes, $meta);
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

        return $this->states->transition($booking, ProviderJobStatus::DRIVER_CANCELLED, $attributes, [
            'actor_type' => 'provider',
            'actor_id' => $provider->id,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);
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

            return $this->states->transition($locked, ProviderJobStatus::COMPLETED, $attributes, [
                'actor_type' => $automatic ? 'system' : 'customer',
                'actor_id' => $automatic ? null : $customerId,
                'note' => $automatic ? 'Auto-confirmed after the confirmation window.' : 'Customer confirmed job completion.',
            ]);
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

        return [
            'id' => (int) $booking->id,
            'reference' => $booking->merchant_booking_id,
            'title' => ($meta['category'] ?? null) ?: 'Service job',
            'status' => $status,
            'status_label' => $this->statusLabel($booking),
            'status_tone' => $this->statusTone($status, $pending),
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
        ];
    }

    private function baseQuery(Driver $provider): Builder
    {
        $query = Booking::query()->where('bookings.driver_id', $provider->id);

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
