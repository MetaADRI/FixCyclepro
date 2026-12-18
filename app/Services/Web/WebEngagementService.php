<?php

namespace App\Services\Web;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Provider\ProviderJobStateService;
use App\Services\Provider\ProviderProfileService;
use App\Services\Provider\ProviderRatingService;
use App\Services\Provider\ProviderReliabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class WebEngagementService
{
    public function __construct(
        private ProviderJobStateService $states,
        private ProviderJobLifecycleService $jobs,
        private WebEngagementNotificationService $notifications,
        private ProviderProfileService $profiles,
        private ProviderRatingService $ratings,
        private ProviderReliabilityService $reliability
    ) {
    }

    public function create(array $data, $user): Booking
    {
        return DB::transaction(function () use ($data, $user) {
            $this->assertVerifiedPhone($user);
            if (Schema::hasTable('users')) {
                User::where('id', $user->id)->lockForUpdate()->first();
            }
            $this->assertDailyLimit($user);

            $provider = $this->provider((int) $data['provider_id']);
            $service = $this->resolveService($provider, $data);
            $location = $this->resolveLocation($data, $user);
            $this->assertNoOpenPair($user, $provider);

            $booking = new Booking();
            $booking->merchant_id = $user->merchant_id ?? $provider->merchant_id;
            $booking->user_id = $user->id;
            $booking->driver_id = $provider->id;
            $booking->segment_id = $service['segment_id'];
            $booking->service_type_id = $service['service_type_id'];
            $booking->country_area_id = $data['country_area_id'] ?? ($user->country_area_id ?? null);
            $booking->booking_type = !empty($data['later_booking_date']) ? 2 : 1;
            $booking->booking_status = ProviderJobStatus::REQUESTED;
            $booking->booking_timestamp = now();
            $booking->pickup_latitude = $location['lat'];
            $booking->pickup_longitude = $location['lng'];
            $booking->pickup_location = $location['address'];
            $booking->additional_notes = $data['description'] ?? null;
            $booking->later_booking_date = $data['later_booking_date'] ?? null;
            $booking->later_booking_time = $data['later_booking_time'] ?? null;
            $booking->platform = 2;

            if (Schema::hasColumn('bookings', 'dispatch_mode')) {
                $booking->dispatch_mode = 'direct_engage';
            }
            if (Schema::hasColumn('bookings', 'provider_substatus')) {
                $booking->provider_substatus = 'requested';
            }
            if (Schema::hasColumn('bookings', 'estimate_bill') && $service['price'] !== null) {
                $booking->estimate_bill = $service['price'];
            }

            $booking->save();

            $this->writeMeta($booking, [
                'dispatch_mode' => 'direct_engage',
                'provider_id' => (int) $provider->id,
                'service_offering_id' => $service['offering_id'],
                'service_type_id' => $service['service_type_id'],
                'service_name' => $service['name'],
                'description' => $data['description'] ?? null,
                'job_location' => $location['address'],
                'job_latitude' => $location['lat'],
                'job_longitude' => $location['lng'],
                'preferred_time' => !empty($data['later_booking_date'])
                    ? trim($data['later_booking_date'] . ' ' . ($data['later_booking_time'] ?? ''))
                    : 'now',
                'photos' => $data['photos'] ?? [],
                'shortlist' => collect($data['shortlist'] ?? [])->map(fn ($id) => (int) $id)->filter()->values()->all(),
                'eta_minutes' => null,
                'contact_revealed_at' => null,
                'arrival' => null,
            ]);

            $booking = $booking->fresh();
            $providerName = $this->driverName($provider);

            $this->notifications->notifyProvider(
                $provider,
                $booking,
                'direct_engagement_created',
                'New direct engagement',
                $providerName . ' has a new service request from a customer. Respond with an ETA.',
                ['booking_id' => $booking->id, 'status' => ProviderJobStatus::REQUESTED]
            );
            $this->notifications->notifyCustomer(
                $user,
                $booking,
                'direct_engagement_created',
                'Engagement sent to ' . $providerName,
                'Waiting for the provider to accept your request.',
                ['booking_id' => $booking->id, 'provider_id' => (int) $provider->id]
            );

            return $booking;
        });
    }

    public function listForUser($user, int $limit = 50): array
    {
        if (!$user) {
            return [];
        }

        $query = Booking::where('user_id', $user->id);
        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->where('dispatch_mode', 'direct_engage');
        }

        return $query->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Booking $booking) => $this->payload($booking))
            ->all();
    }

    public function owned($user, int $id): ?Booking
    {
        if (!$user) {
            return null;
        }

        $query = Booking::where('id', $id)->where('user_id', $user->id);
        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->where('dispatch_mode', 'direct_engage');
        }

        return $query->first();
    }

    public function createContext($user, int $providerId, ?float $lat = null, ?float $lng = null, array $context = []): ?array
    {
        $provider = $this->profiles->find($providerId);
        if (!$provider) {
            return null;
        }

        return [
            'profile' => $this->profiles->build($provider, $lat, $lng),
            'context' => [
                'lat' => $lat ?? ($context['lat'] ?? null),
                'lng' => $lng ?? ($context['lng'] ?? null),
                'address' => $context['address'] ?? null,
                'segment_id' => $context['segment_id'] ?? null,
                'service_type_id' => $context['service_type_id'] ?? null,
            ],
        ];
    }

    public function payload(Booking $booking, bool $detailed = false): array
    {
        $meta = $this->meta($booking);
        $status = (int) $booking->booking_status;
        $pending = $this->isAwaitingConfirmation($booking);
        $substatus = Schema::hasColumn('bookings', 'provider_substatus') ? (string) ($booking->provider_substatus ?? '') : '';
        $terminal = in_array($status, ProviderJobStatus::terminal(), true);
        $photos = $meta['photos'] ?? [];
        $rating = $this->ratings->reviewForBooking($booking);
        $noShowReport = $this->reliability->reportForBooking($booking);

        $payload = [
            'id' => (int) $booking->id,
            'reference' => $booking->merchant_booking_id,
            'status' => $status,
            'status_key' => ProviderJobStatus::legacyToProvider($status),
            'status_label' => $this->customerStatusLabel($status, $pending, $substatus),
            'provider' => $this->providerSummary($booking, $meta),
            'service_name' => $meta['service_name'] ?? null,
            'description' => $booking->additional_notes,
            'job_location' => $meta['job_location'] ?? $booking->pickup_location,
            'job_latitude' => $meta['job_latitude'] ?? $booking->pickup_latitude,
            'job_longitude' => $meta['job_longitude'] ?? $booking->pickup_longitude,
            'preferred_time' => $meta['preferred_time'] ?? null,
            'photos' => is_array($photos) ? array_values($photos) : [],
            'eta_minutes' => $meta['eta_minutes'] ?? null,
            'provider_substatus' => $substatus ?: null,
            'arrival' => $meta['arrival'] ?? null,
            'created_at' => $this->dateString($booking->created_at),
            'can_contact' => !$terminal,
            'can_cancel' => in_array($status, [ProviderJobStatus::REQUESTED, ProviderJobStatus::ACCEPTED], true) && !$pending,
            'can_confirm' => $pending,
            'rating' => $rating,
            'can_rate' => $status === ProviderJobStatus::COMPLETED && $rating === null,
            'no_show_report' => $noShowReport,
            'can_report_no_show' => $noShowReport === null && in_array($status, [ProviderJobStatus::REQUESTED, ProviderJobStatus::ACCEPTED], true),
            'is_awaiting_confirmation' => $pending,
            'customer_confirmed_at' => $this->dateString($booking->customer_confirmed_at ?? null),
            'auto_confirm_at' => $this->dateString($booking->auto_confirm_at ?? null),
        ];

        if ($detailed) {
            $payload['history'] = $this->jobs->payload($booking)['history'] ?? [];
            $reason = Schema::hasColumn('bookings', 'cancel_reason_code') ? $booking->cancel_reason_code : null;
            if ($reason === 'provider_declined_direct_engage' && $booking->user_id) {
                $customer = User::find($booking->user_id);
                if ($customer) {
                    $payload['suggestions'] = $this->suggestions($customer, $meta['shortlist'] ?? [], (int) $booking->driver_id);
                }
            }
        }

        return $payload;
    }

    public function shortlistFor(Booking $booking): array
    {
        $shortlist = $this->meta($booking)['shortlist'] ?? [];

        return is_array($shortlist) ? array_values($shortlist) : [];
    }

    public function contactReveal(Booking $booking, $user): array
    {
        $this->assertOwned($booking, $user);
        if (in_array((int) $booking->booking_status, ProviderJobStatus::terminal(), true)) {
            throw ValidationException::withMessages(['engagement' => 'Contact is no longer available for this engagement.']);
        }

        $provider = Driver::find($booking->driver_id);
        if (!$provider) {
            throw ValidationException::withMessages(['engagement' => 'Provider not found.']);
        }

        $phone = $this->firstProviderPhone($provider);
        if ($phone === null) {
            throw ValidationException::withMessages(['engagement' => 'This provider has not shared a contact number yet.']);
        }

        if (Schema::hasTable('web_contact_reveals')) {
            DB::table('web_contact_reveals')->insert([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'driver_id' => $provider->id,
                'phone_last4' => substr(preg_replace('/\D/', '', $phone) ?: '', -4),
                'ip' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 500),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->writeMeta($booking, ['contact_revealed_at' => now()->toIso8601String()]);
        $digits = preg_replace('/\D/', '', $phone) ?: '';

        return [
            'name' => $this->driverName($provider),
            'phone' => $phone,
            'tel' => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
            'whatsapp' => $digits !== '' ? 'https://wa.me/' . $digits : null,
        ];
    }

    public function cancel(Booking $booking, $user): Booking
    {
        $this->assertOwned($booking, $user);
        $status = (int) $booking->booking_status;
        if (!in_array($status, [ProviderJobStatus::REQUESTED, ProviderJobStatus::ACCEPTED], true)) {
            throw ValidationException::withMessages(['engagement' => 'This engagement can no longer be cancelled.']);
        }

        $attributes = [];
        if (Schema::hasColumn('bookings', 'cancel_reason_code')) {
            $attributes['cancel_reason_code'] = 'customer_cancelled_direct_engage';
        }
        if (Schema::hasColumn('bookings', 'provider_substatus')) {
            $attributes['provider_substatus'] = null;
        }

        $booking = $this->states->transition($booking, ProviderJobStatus::USER_CANCELLED, $attributes, [
            'actor_type' => 'customer',
            'actor_id' => $user->id,
            'note' => 'Customer cancelled the direct engagement.',
        ]);

        $provider = Driver::find($booking->driver_id);
        if ($provider) {
            $this->notifications->notifyProvider(
                $provider,
                $booking,
                'direct_engagement_cancelled',
                'Engagement cancelled',
                'The customer cancelled this engagement.',
                ['booking_id' => $booking->id, 'status' => ProviderJobStatus::USER_CANCELLED]
            );
        }

        return $booking;
    }

    public function confirm(Booking $booking, $user): Booking
    {
        $this->assertOwned($booking, $user);

        return $this->jobs->confirmCompletion($booking, (int) $user->id);
    }

    public function notifications($user): array
    {
        return $this->notifications->customerNotifications($user);
    }

    public function markNotificationRead($user, int $notificationId): bool
    {
        return $this->notifications->markCustomerRead($user, $notificationId);
    }

    public function unreadNotifications($user): int
    {
        return $this->notifications->unreadCount($user);
    }

    public function suggestions($user, array $shortlist, int $excludeProviderId): array
    {
        $ids = collect($shortlist)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->reject(fn ($id) => $id === $excludeProviderId)
            ->values()
            ->all();

        if (empty($ids) || !Schema::hasTable('drivers')) {
            return [];
        }

        $busy = [];
        if (Schema::hasTable('bookings')) {
            $query = DB::table('bookings')
                ->where('user_id', $user->id)
                ->whereIn('driver_id', $ids)
                ->whereNotIn('booking_status', ProviderJobStatus::terminal());
            if (Schema::hasColumn('bookings', 'dispatch_mode')) {
                $query->where('dispatch_mode', 'direct_engage');
            }
            $busy = $query->pluck('driver_id')->map(fn ($id) => (int) $id)->all();
        }

        $drivers = Driver::whereIn('id', array_diff($ids, $busy))
            ->where(function ($q) {
                $q->whereNull('driver_delete')->orWhere('driver_delete', 0);
            })
            ->get()
            ->keyBy('id');

        return collect($ids)->map(function (int $id) use ($drivers) {
            $driver = $drivers->get($id);
            if (!$driver) {
                return null;
            }
            $profile = $this->profiles->build($driver);
            $firstService = $profile['services'][0] ?? null;

            return [
                'id' => (int) $driver->id,
                'name' => $profile['name'] ?: 'Provider',
                'photo' => $profile['photo'],
                'rating' => $profile['rating'],
                'verified' => $profile['verified'],
                'badge' => $profile['badge'],
                'headline' => $profile['headline'],
                'price_from' => $firstService['price_from'] ?? null,
                'unit' => $firstService['unit'] ?? null,
                'currency' => $firstService['currency'] ?? 'ZMW',
            ];
        })->filter()->values()->all();
    }

    private function assertVerifiedPhone($user): void
    {
        if (!config('web.engagement_require_verified_phone', true)) {
            return;
        }

        $verified = (string) ($user->PhoneVerified ?? '0') === '1'
            || (int) ($user->signup_status ?? 0) >= (int) config('web.engagement_verified_phone_signup_status', 2);

        if (!$verified && Schema::hasTable('user_otp_checks')) {
            $query = DB::table('user_otp_checks');
            if (Schema::hasColumn('user_otp_checks', 'status')) {
                $query->where('status', 1);
            }
            if (Schema::hasColumn('user_otp_checks', 'check_value')) {
                $query->where('check_value', $user->UserPhone);
            }
            if (Schema::hasColumn('user_otp_checks', 'check_for')) {
                $query->whereIn('check_for', ['phone', 'Phone', 'UserPhone', 'user_phone']);
            }
            $verified = $query->exists();
        }

        if (!$verified) {
            throw ValidationException::withMessages([
                'phone' => 'Verify your phone number before engaging a provider.',
            ]);
        }
    }

    private function assertDailyLimit($user): void
    {
        $limit = (int) config('web.engagement_daily_limit', 10);
        if ($limit <= 0) {
            return;
        }

        $query = Booking::where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay());
        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->where('dispatch_mode', 'direct_engage');
        }

        if ($query->count() >= $limit) {
            throw ValidationException::withMessages([
                'engagement' => 'Daily engagement limit reached. Please try again tomorrow.',
            ]);
        }
    }

    private function assertNoOpenPair($user, Driver $provider): void
    {
        $query = Booking::where('user_id', $user->id)
            ->where('driver_id', $provider->id)
            ->whereNotIn('booking_status', ProviderJobStatus::terminal());
        if (Schema::hasColumn('bookings', 'dispatch_mode')) {
            $query->where('dispatch_mode', 'direct_engage');
        }

        if ($query->lockForUpdate()->exists()) {
            throw ValidationException::withMessages([
                'engagement' => 'You already have an open engagement with this provider.',
            ]);
        }
    }

    private function provider(int $providerId): Driver
    {
        if (!Schema::hasTable('drivers')) {
            throw ValidationException::withMessages(['provider' => 'Provider directory is unavailable.']);
        }

        $provider = Driver::where('id', $providerId)
            ->where(function ($q) {
                $q->whereNull('driver_delete')->orWhere('driver_delete', 0);
            })
            ->first();

        if (!$provider) {
            throw ValidationException::withMessages(['provider' => 'Provider not found.']);
        }
        if (Schema::hasColumn('drivers', 'driver_admin_status') && (int) ($provider->driver_admin_status ?? 0) !== 1) {
            throw ValidationException::withMessages(['provider' => 'This provider is not available for direct engagements.']);
        }
        if (Schema::hasColumn('drivers', 'provider_can_receive_requests') && !(bool) ($provider->provider_can_receive_requests ?? false)) {
            throw ValidationException::withMessages(['provider' => 'This provider is not accepting requests right now.']);
        }

        return $provider;
    }

    private function resolveService(Driver $provider, array $data): array
    {
        $result = [
            'offering_id' => null,
            'service_type_id' => null,
            'segment_id' => null,
            'name' => 'Service',
            'price' => null,
            'currency' => 'ZMW',
        ];
        $offeringId = !empty($data['service_offering_id']) ? (int) $data['service_offering_id'] : null;

        if ($offeringId && Schema::hasTable('provider_service_offerings')) {
            $query = DB::table('provider_service_offerings')
                ->where('id', $offeringId)
                ->where('driver_id', $provider->id);
            if (Schema::hasColumn('provider_service_offerings', 'is_active')) {
                $query->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                });
            }
            $offering = $query->first();
            if (!$offering) {
                throw ValidationException::withMessages(['service_offering_id' => 'Selected service is not offered by this provider.']);
            }

            $result['offering_id'] = (int) $offering->id;
            $result['service_type_id'] = $offering->service_type_id !== null ? (int) $offering->service_type_id : null;
            $result['segment_id'] = $offering->segment_id !== null ? (int) $offering->segment_id : null;
            if (Schema::hasColumn('provider_service_offerings', 'price_amount')) {
                $result['price'] = $offering->price_amount !== null ? (float) $offering->price_amount : null;
            }
            if (Schema::hasColumn('provider_service_offerings', 'currency') && $offering->currency) {
                $result['currency'] = $offering->currency;
            }
            $result['name'] = $offering->custom_service_name ?: $this->serviceName($result['service_type_id'], $result['segment_id']);

            return $result;
        }

        $result['service_type_id'] = !empty($data['service_type_id']) ? (int) $data['service_type_id'] : null;
        $result['segment_id'] = !empty($data['segment_id']) ? (int) $data['segment_id'] : null;
        if ($result['segment_id'] === null && Schema::hasTable('driver_segment')) {
            $result['segment_id'] = DB::table('driver_segment')->where('driver_id', $provider->id)->value('segment_id');
            $result['segment_id'] = $result['segment_id'] !== null ? (int) $result['segment_id'] : null;
        }
        $result['name'] = $this->serviceName($result['service_type_id'], $result['segment_id']);

        return $result;
    }

    private function serviceName(?int $serviceTypeId, ?int $segmentId): string
    {
        if ($serviceTypeId && Schema::hasTable('service_types') && Schema::hasColumn('service_types', 'serviceName')) {
            $name = DB::table('service_types')->where('id', $serviceTypeId)->value('serviceName');
            if ($name) {
                return (string) $name;
            }
        }
        if ($segmentId && Schema::hasTable('segments') && Schema::hasColumn('segments', 'name')) {
            $name = DB::table('segments')->where('id', $segmentId)->value('name');
            if ($name) {
                return (string) $name;
            }
        }

        return 'Service';
    }

    private function resolveLocation(array $data, $user): array
    {
        $address = $data['job_location'] ?? $data['pickup_location'] ?? null;
        $lat = $this->numericOrNull($data['job_latitude'] ?? $data['pickup_latitude'] ?? null);
        $lng = $this->numericOrNull($data['job_longitude'] ?? $data['pickup_longitude'] ?? null);

        if (($lat === null || $lng === null) && Schema::hasTable('user_addresses')) {
            $row = DB::table('user_addresses')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->first();
            if ($row) {
                $lat = $lat ?? $this->numericOrNull($row->latitude ?? null);
                $lng = $lng ?? $this->numericOrNull($row->longitude ?? null);
                if (!$address) {
                    $parts = array_filter([
                        $row->house_name ?? null,
                        $row->building ?? null,
                        $row->land_mark ?? null,
                        $row->address ?? null,
                    ]);
                    $address = implode(', ', $parts) ?: ($row->address_title ?? null);
                }
            }
        }

        if ($lat === null || $lng === null) {
            throw ValidationException::withMessages([
                'job_location' => 'Choose the exact job location on the map.',
            ]);
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'address' => $address ?: ($lat . ', ' . $lng),
        ];
    }

    private function numericOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function assertOwned(Booking $booking, $user): void
    {
        $owned = $this->owned($user, (int) $booking->id);
        if (!$owned) {
            throw ValidationException::withMessages(['engagement' => 'Engagement not found.']);
        }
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

    private function customerStatusLabel(int $status, bool $pending, string $substatus): string
    {
        if ($pending) {
            return 'Awaiting your confirmation';
        }
        if ($status === ProviderJobStatus::REQUESTED) {
            return 'Engaged — waiting for provider';
        }
        if ($status === ProviderJobStatus::ACCEPTED && $substatus === ProviderJobStatus::PROVIDER_EN_ROUTE) {
            return 'Provider is on the way';
        }
        if ($status === ProviderJobStatus::COMPLETED && $substatus === 'rated') {
            return 'Rated';
        }

        return [
            ProviderJobStatus::ACCEPTED => 'Provider accepted',
            ProviderJobStatus::ARRIVED => 'Provider has arrived',
            ProviderJobStatus::STARTED => 'Job in progress',
            ProviderJobStatus::COMPLETED => 'Completed',
            ProviderJobStatus::USER_CANCELLED => 'Cancelled',
            ProviderJobStatus::DRIVER_CANCELLED => 'Provider declined',
            ProviderJobStatus::ADMIN_CANCELLED => 'Cancelled by support',
            ProviderJobStatus::EXPIRED => 'Expired',
            ProviderJobStatus::AUTO_EXPIRED => 'Expired',
        ][$status] ?? 'Engagement';
    }

    private function providerSummary(Booking $booking, array $meta): ?array
    {
        $provider = Driver::find($booking->driver_id);
        if (!$provider) {
            return null;
        }

        return [
            'id' => (int) $provider->id,
            'name' => $this->driverName($provider),
            'photo' => $provider->profile_image ? get_image($provider->profile_image, 'driver', $provider->merchant_id) : null,
            'rating' => $provider->rating !== null ? (float) $provider->rating : null,
            'verified' => !empty($provider->provider_verified_badge) || (int) ($provider->driver_admin_status ?? 0) === 1,
            'badge' => $provider->provider_verified_badge ?? null,
            'headline' => $provider->provider_headline ?? null,
            'service_name' => $meta['service_name'] ?? null,
        ];
    }

    private function driverName(Driver $provider): string
    {
        $name = trim(($provider->first_name ?? '') . ' ' . ($provider->last_name ?? ''));

        return $name !== '' ? $name : 'Provider';
    }

    private function firstProviderPhone(Driver $provider): ?string
    {
        foreach (['phoneNumber', 'UserPhone', 'phone', 'mobile_number', 'driver_phone'] as $field) {
            $value = $provider->getAttribute($field);
            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }

    private function meta(Booking $booking): array
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return [];
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_engagement'] ?? []);
    }

    private function writeMeta(Booking $booking, array $meta): void
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return;
        }

        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $raw['web_engagement'] = array_merge($this->meta($booking), $meta);
        $booking->additional_information = json_encode($raw);
        $booking->save();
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
}
