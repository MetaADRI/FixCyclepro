<?php

use App\Enums\ProviderJobStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProviderWebDemoSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Password123!';

    public function run()
    {
        $merchant = $this->merchant();
        $this->seedCatalog();
        $customers = $this->seedCustomers((int) $merchant->id);
        $providers = $this->seedProviders((int) $merchant->id);
        $this->seedOfferings($providers);
        $this->seedEngagements($providers, $customers, (int) $merchant->id);
        $this->seedScores($providers);

        if ($this->command) {
            $this->command->info('seeded: '.count($providers).' providers, '.count($customers).' customers, demo engagements and reviews');
        }
    }

    private function merchant(): object
    {
        $webMerchantId = (int) config('web.merchant_id');
        if ($webMerchantId > 0) {
            $merchant = DB::table('merchants')->where('id', $webMerchantId)->first();
            if ($merchant) {
                return $merchant;
            }
        }
        $merchant = DB::table('merchants')->orderBy('id')->first();
        if ($merchant) {
            return $merchant;
        }

        $data = [
            'BusinessName' => 'FixCycle Demo',
            'business_name' => 'FixCycle Demo',
            'alias_name' => 'fixcycle',
            'merchant_status' => 1,
            'merchant_email' => 'demo@fixcycle.test',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $id = DB::table('merchants')->insertGetId($this->filtered('merchants', $data));

        return DB::table('merchants')->where('id', $id)->first();
    }

    private function seedCatalog(): void
    {
        if (Schema::hasTable('service_areas')) {
            require_once database_path('seeders/ServiceAreaSeeder.php');
            (new \Database\Seeders\ServiceAreaSeeder())->run();
        }
        if (Schema::hasTable('segments') && Schema::hasTable('service_types')) {
            require_once database_path('seeders/ServiceCatalogSeeder.php');
            (new \Database\Seeders\ServiceCatalogSeeder())->run();
        }
    }

    private function seedCustomers(int $merchantId): array
    {
        $names = ['Demo Customer', 'Chipo Banda', 'Lusaka Mwila'];
        $ids = [];
        foreach ($names as $index => $fullName) {
            $email = $index === 0 ? 'customer.demo@fixcycle.test' : sprintf('customer.demo.%02d@fixcycle.test', $index + 1);
            $parts = explode(' ', $fullName);
            $data = [
                'merchant_id' => $merchantId,
                'user_merchant_id' => $merchantId,
                'country_area_id' => 1,
                'first_name' => $parts[0],
                'last_name' => $parts[1] ?? '',
                'email' => $email,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'UserPhone' => '+260977'.str_pad((string) (100000 + $index), 6, '0', STR_PAD_LEFT),
                'phone' => '+260977'.str_pad((string) (100000 + $index), 6, '0', STR_PAD_LEFT),
                'unique_number' => 'FIXCUST'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'PhoneVerified' => 1,
                'EmailVerified' => 1,
                'phone_verified_at' => now(),
                'signup_status' => 'approved',
                'UserStatus' => 1,
                'user_delete' => 0,
                'ReferralCode' => 'FIXC'.strtoupper(Str::random(6)),
                'created_at' => now()->subDays(60 - $index),
                'updated_at' => now(),
            ];
            $ids[] = $this->upsertBy('users', ['email' => $email], $data);
        }

        return $ids;
    }

    private function seedProviders(int $merchantId): array
    {
        $profiles = [
            ['first' => 'Mwamba', 'last' => 'Musonda', 'category' => 'Electrician', 'area' => 'Woodlands', 'years' => 12, 'skills' => 'House wiring, DB boards, Inverter installation, Fault finding', 'languages' => 'English, Bemba', 'credentials' => 'Certified electrician with 12 years residential and commercial experience.', 'rating' => 4.9, 'reviews' => 18, 'jobs' => 84, 'price' => 180],
            ['first' => 'Chanda', 'last' => 'Phiri', 'category' => 'Plumber', 'area' => 'Kabulonga', 'years' => 9, 'skills' => 'Leak repair, Geyser installation, Drain unblocking, Bathroom fittings', 'languages' => 'English, Nyanja', 'credentials' => 'Trade-tested plumber with borehole and solar-geyser experience.', 'rating' => 4.8, 'reviews' => 14, 'jobs' => 72, 'price' => 160],
            ['first' => 'Banda', 'last' => 'Zulu', 'category' => 'Carpenter/Woodworker', 'area' => 'Chilenje', 'years' => 15, 'skills' => 'Custom doors, Built-in wardrobes, Roof trusses, Furniture repair', 'languages' => 'English, Bemba, Nyanja', 'credentials' => 'Master carpenter; completed 100+ bespoke joinery jobs in Lusaka.', 'rating' => 4.9, 'reviews' => 16, 'jobs' => 96, 'price' => 220],
            ['first' => 'Tembo', 'last' => 'Banda', 'category' => 'Painter', 'area' => 'Matero', 'years' => 7, 'skills' => 'Interior painting, Exterior rendering, Wall repairs, Colour matching', 'languages' => 'English, Bemba', 'credentials' => 'Interior and exterior painter with waterproofing certification.', 'rating' => 4.6, 'reviews' => 11, 'jobs' => 58, 'price' => 140],
            ['first' => 'Ncube', 'last' => 'Mwale', 'category' => 'Air-conditioning and refrigeration technician', 'area' => 'Kalingalinga', 'years' => 10, 'skills' => 'AC servicing, Refrigerant recharge, Fridge repair, Cold-room setup', 'languages' => 'English, Nyanja', 'credentials' => 'HVAC and refrigeration technician; certified refrigerant handling.', 'rating' => 4.8, 'reviews' => 13, 'jobs' => 68, 'price' => 240],
            ['first' => 'Sakala', 'last' => 'Chisenga', 'category' => 'Appliance repair', 'area' => 'Kabwata', 'years' => 8, 'skills' => 'Washing machines, Stoves, Microwave ovens, Dishwashers', 'languages' => 'English, Bemba', 'credentials' => 'White-goods technician with manufacturer diagnostic training.', 'rating' => 4.7, 'reviews' => 12, 'jobs' => 63, 'price' => 170],
            ['first' => 'Mwila', 'last' => 'Lubasi', 'category' => 'Phone repair', 'area' => 'Garden', 'years' => 6, 'skills' => 'Screen replacement, Battery swaps, Charging ports, Water damage', 'languages' => 'English, Nyanja', 'credentials' => 'Mobile device repair specialist with data-recovery experience.', 'rating' => 4.9, 'reviews' => 21, 'jobs' => 110, 'price' => 120],
            ['first' => 'Kachingwe', 'last' => 'Monze', 'category' => 'Laptop/Computer repair', 'area' => 'Roma', 'years' => 11, 'skills' => 'Laptop diagnostics, SSD upgrades, Networking, Data recovery', 'languages' => 'English, Bemba', 'credentials' => 'CompTIA A+ certified IT technician supporting homes and offices.', 'rating' => 4.8, 'reviews' => 15, 'jobs' => 79, 'price' => 190],
            ['first' => 'Mulenga', 'last' => 'Mubanga', 'category' => 'House cleaner', 'area' => 'Olympia', 'years' => 5, 'skills' => 'Deep cleaning, Move-in cleaning, Laundry and ironing, Office cleaning', 'languages' => 'English, Nyanja', 'credentials' => 'Vetted domestic cleaning professional with eco-friendly products.', 'rating' => 4.7, 'reviews' => 17, 'jobs' => 92, 'price' => 130],
            ['first' => 'Hamaamba', 'last' => 'Siame', 'category' => 'Solar installer', 'area' => 'Kamwala', 'years' => 13, 'skills' => 'Solar PV systems, Inverters, Battery storage, Backup wiring', 'languages' => 'English, Bemba, Nyanja', 'credentials' => 'Certified solar PV installer with 100+ Lusaka installations.', 'rating' => 5.0, 'reviews' => 19, 'jobs' => 88, 'price' => 260],
        ];
        $centres = $this->lusakaNeighbourhoodCentres();
        $providers = [];

        foreach ($profiles as $index => $profile) {
            $i = $index + 1;
            $email = $i === 1 ? 'provider.demo@fixcycle.test' : sprintf('provider.demo.%02d@fixcycle.test', $i);
            $location = $this->providerLocation($i, $centres, $profile['area']);
            $now = now();
            $data = [
                'merchant_id' => $merchantId,
                'driver_merchant_id' => $merchantId,
                'country_area_id' => 1,
                'driver_country_area_id' => 1,
                'first_name' => $profile['first'],
                'last_name' => $profile['last'],
                'fullName' => $profile['first'].' '.$profile['last'],
                'email' => $email,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'phoneNumber' => '+260955'.str_pad((string) (200000 + $i), 6, '0', STR_PAD_LEFT),
                'phone' => '+260955'.str_pad((string) (200000 + $i), 6, '0', STR_PAD_LEFT),
                'phone_number' => '+260955'.str_pad((string) (200000 + $i), 6, '0', STR_PAD_LEFT),
                'phone_iso' => 'ZM',
                'profile_image' => '',
                'driver_admin_status' => 1,
                'driver_delete' => 0,
                'driver_verify_status' => 1,
                'signupFrom' => 1,
                'signupStep' => 1,
                'driver_available' => 1,
                'driver_email_verified' => 1,
                'provider_onboarding_status' => 'approved',
                'provider_profile_completeness' => 100,
                'provider_can_receive_requests' => 1,
                'is_active_now' => 1,
                'last_seen_at' => $now,
                'active_since_at' => $now->copy()->subMinutes(4),
                'share_live_location' => 0,
                'location_source' => 'base',
                'provider_service_lat' => $location['lat'],
                'provider_service_lng' => $location['lng'],
                'current_latitude' => $location['lat'],
                'current_longitude' => $location['lng'],
                'service_location' => $location['name'].', Lusaka',
                'provider_service_radius_km' => 10,
                'provider_reliability_score' => 85 + ($i % 15),
                'rating' => $profile['rating'],
                'total_rating' => $profile['reviews'],
                'total_trips' => $profile['jobs'],
                'provider_headline' => $profile['category'].' in '.$location['name'],
                'provider_bio' => $profile['credentials'],
                'years_experience' => $profile['years'],
                'provider_skills' => $profile['skills'],
                'languages_known' => $profile['languages'],
                'provider_credentials_notes' => $profile['credentials'],
                'provider_verified_badge' => 'Verified',
                'is_suspended' => null,
                'created_at' => $now->copy()->subDays(90 - $i),
                'updated_at' => $now,
            ];
            $id = $this->upsertBy('drivers', ['email' => $email], $data);
            $providers[] = [
                'id' => $id,
                'email' => $email,
                'category' => $profile['category'],
                'name' => $profile['first'].' '.$profile['last'],
                'lat' => $location['lat'],
                'lng' => $location['lng'],
                'area' => $location['name'],
                'rating' => $profile['rating'],
                'review_count' => $profile['reviews'],
                'jobs' => $profile['jobs'],
                'badge' => $profile['rating'] >= 4.8 ? 'Top Rated' : 'Verified',
                'price' => $profile['price'],
            ];
        }

        return $providers;
    }

    private function lusakaNeighbourhoodCentres(): array
    {
        $centres = [];
        if (Schema::hasTable('service_area_neighbourhoods')) {
            $rows = DB::table('service_area_neighbourhoods as n')
                ->join('service_areas as a', 'a.id', '=', 'n.service_area_id')
                ->where('a.slug', 'lusaka')
                ->select('n.name', 'n.lat', 'n.lng')
                ->get();
            foreach ($rows as $row) {
                if ($row->lat !== null && $row->lng !== null) {
                    $centres[] = ['name' => (string) $row->name, 'lat' => (float) $row->lat, 'lng' => (float) $row->lng];
                }
            }
        }
        if ($centres) {
            return $centres;
        }

        return [
            ['name' => 'Woodlands', 'lat' => -15.3900, 'lng' => 28.3300],
            ['name' => 'Kabulonga', 'lat' => -15.4320, 'lng' => 28.3380],
            ['name' => 'Cairo Road', 'lat' => -15.4150, 'lng' => 28.2830],
            ['name' => 'Manda Hill', 'lat' => -15.4280, 'lng' => 28.3040],
            ['name' => 'Kamwala', 'lat' => -15.4550, 'lng' => 28.2860],
            ['name' => 'Bishop’s Hill', 'lat' => -15.4060, 'lng' => 28.3150],
        ];
    }

    private function providerLocation(int $i, array $centres, ?string $area = null): array
    {
        $base = $centres[($i - 1) % count($centres)];
        if ($area !== null) {
            foreach ($centres as $centre) {
                if ($centre['name'] === $area) {
                    $base = $centre;
                    break;
                }
            }
        }
        $jitterLat = sin($i * 1.7) * 0.002;
        $jitterLng = cos($i * 1.3) * 0.002;

        return [
            'name' => $base['name'],
            'lat' => round($base['lat'] + $jitterLat, 6),
            'lng' => round($base['lng'] + $jitterLng, 6),
        ];
    }

    private function seedOfferings(array $providers): void
    {
        if (!Schema::hasTable('provider_service_offerings') || !Schema::hasTable('service_types')) {
            return;
        }
        $serviceTypes = DB::table('service_types')->get();
        if ($serviceTypes->isEmpty()) {
            return;
        }
        $byName = [];
        foreach ($serviceTypes as $type) {
            $byName[(string) $type->serviceName] = $type;
        }
        foreach ($providers as $index => $provider) {
            $type = $byName[$provider['category']] ?? $serviceTypes->first();
            $data = [
                'driver_id' => $provider['id'],
                'segment_id' => $type->segment_id ?? null,
                'service_type_id' => $type->id,
                'custom_service_name' => $provider['category'],
                'description' => $provider['name'].' offers '.$provider['category'].' in '.$provider['area'].'.',
                'pricing_mode' => 'fixed',
                'price_amount' => $provider['price'],
                'price_from' => $provider['price'],
                'price_to' => $provider['price'] + 90,
                'pricing_unit' => 'job',
                'currency' => 'ZMW',
                'is_active' => 1,
                'is_custom' => 0,
                'approval_status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $this->upsertBy('provider_service_offerings', [
                'driver_id' => $provider['id'],
                'service_type_id' => $type->id,
            ], $data);

            if (Schema::hasTable('driver_service_type')) {
                $this->insertIfMissing('driver_service_type', [
                    'driver_id' => $provider['id'],
                    'service_type_id' => $type->id,
                ], [
                    'driver_id' => $provider['id'],
                    'segment_id' => $type->segment_id ?? null,
                    'service_type_id' => $type->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if (Schema::hasTable('driver_segment') && $type->segment_id !== null) {
                $this->insertIfMissing('driver_segment', [
                    'driver_id' => $provider['id'],
                    'segment_id' => $type->segment_id,
                ], [
                    'driver_id' => $provider['id'],
                    'segment_id' => $type->segment_id,
                ]);
            }
        }
    }

    private function seedEngagements(array $providers, array $customers, int $merchantId): void
    {
        if (!Schema::hasTable('bookings')) {
            return;
        }
        $statuses = [
            ProviderJobStatus::REQUESTED,
            ProviderJobStatus::ACCEPTED,
            ProviderJobStatus::ARRIVED,
            ProviderJobStatus::STARTED,
            ProviderJobStatus::STARTED,
            ProviderJobStatus::COMPLETED,
            ProviderJobStatus::USER_CANCELLED,
            ProviderJobStatus::DRIVER_CANCELLED,
            ProviderJobStatus::ADMIN_CANCELLED,
            ProviderJobStatus::EXPIRED,
            ProviderJobStatus::AUTO_EXPIRED,
            ProviderJobStatus::PARTIAL_ACCEPTED,
        ];
        $bookingIds = [];
        foreach ($statuses as $index => $status) {
            $provider = $providers[$index % count($providers)];
            $bookingIds[] = $this->createDemoBooking(
                $index + 1,
                $provider,
                $customers[$index % count($customers)],
                $status,
                $merchantId,
                $status === ProviderJobStatus::STARTED && $index === 4 ? 'completed_pending_confirmation' : null
            );
        }
        for ($i = 0; $i < 8; $i++) {
            $provider = $providers[($i + 1) % count($providers)];
            $bookingIds[] = $this->createDemoBooking(
                $index = 13 + $i,
                $provider,
                $customers[($i + 1) % count($customers)],
                ProviderJobStatus::COMPLETED,
                $merchantId
            );
        }

        $reviewTexts = [
            'Arrived on time and fixed the issue quickly.',
            'Professional service and clear pricing.',
            'Friendly, careful and worth recommending.',
            'Good communication from arrival to completion.',
        ];
        foreach ($bookingIds as $index => $bookingId) {
            $booking = DB::table('bookings')->where('id', $bookingId)->first();
            if (!$booking || (int) $booking->booking_status !== ProviderJobStatus::COMPLETED || !Schema::hasTable('provider_reviews')) {
                continue;
            }
            $rating = 4 + ($index % 2);
            $reviewId = $this->upsertBy('provider_reviews', ['booking_id' => $bookingId], [
                'booking_id' => $bookingId,
                'driver_id' => $booking->driver_id,
                'user_id' => $booking->user_id,
                'rating' => $rating,
                'review' => $reviewTexts[$index % count($reviewTexts)],
                'is_visible' => 1,
                'source' => 'customer',
                'original_rating' => $rating,
                'rating_reason' => 'quality',
                'rating_tags' => json_encode(['on_time', 'professional']),
                'created_at' => now()->subDays(max(1, 20 - $index)),
                'updated_at' => now(),
            ]);
            if (Schema::hasTable('booking_ratings')) {
                $this->upsertBy('booking_ratings', ['booking_id' => $bookingId], [
                    'booking_id' => $bookingId,
                    'user_id' => $booking->user_id,
                    'provider_id' => $booking->driver_id,
                    'user_rating_points' => json_encode(['driver_rating' => $rating, 'service_rating' => $rating]),
                    'provider_review_id' => $reviewId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->seedNoShowCases($providers, $customers);
    }

    private function createDemoBooking(int $index, array $provider, int $userId, int $status, int $merchantId, ?string $substatus = null): int
    {
        $serviceType = null;
        if (Schema::hasTable('service_types')) {
            $serviceType = DB::table('service_types')->where('serviceName', $provider['category'])->first()
                ?: DB::table('service_types')->orderBy('id')->first();
        }
        $data = [
            'merchant_id' => $merchantId,
            'user_id' => $userId,
            'driver_id' => $provider['id'],
            'segment_id' => $serviceType->segment_id ?? null,
            'service_type_id' => $serviceType->id ?? null,
            'country_area_id' => 1,
            'merchant_booking_id' => 'DEMOJ-'.str_pad((string) $index, 5, '0', STR_PAD_LEFT),
            'booking_type' => 1,
            'booking_status' => $status,
            'booking_timestamp' => now()->subDays(30 - ($index % 20)),
            'pickup_latitude' => $provider['lat'],
            'pickup_longitude' => $provider['lng'],
            'pickup_location' => $provider['area'].', Lusaka',
            'additional_notes' => 'Demo '.$provider['category'].' engagement.',
            'platform' => 2,
            'dispatch_mode' => 'direct_engage',
            'provider_substatus' => $substatus,
            'estimate_bill' => $provider['price'],
            'customer_confirmed_at' => $status === ProviderJobStatus::COMPLETED ? now()->subDays(1) : null,
            'auto_confirm_at' => in_array($status, [ProviderJobStatus::COMPLETED, ProviderJobStatus::STARTED], true) ? now()->addHours(2) : null,
            'additional_information' => json_encode([
                'dispatch_mode' => 'direct_engage',
                'provider_id' => $provider['id'],
                'service_name' => $provider['category'],
                'job_location' => $provider['area'].', Lusaka',
                'contact_revealed_at' => now()->subDays(2)->toIso8601String(),
            ]),
            'created_at' => now()->subDays(30 - ($index % 20)),
            'updated_at' => now(),
        ];
        $bookingId = $this->upsertBy('bookings', ['merchant_booking_id' => $data['merchant_booking_id']], $data);

        if (Schema::hasTable('provider_notifications')) {
            $this->insertIfMissing('provider_notifications', [
                'booking_id' => $bookingId,
                'driver_id' => $provider['id'],
                'type' => 'direct_engagement_created',
            ], [
                'merchant_id' => $merchantId,
                'driver_id' => $provider['id'],
                'booking_id' => $bookingId,
                'type' => 'direct_engagement_created',
                'title' => 'New direct engagement',
                'body' => 'Demo customer sent a '.$provider['category'].' request.',
                'data_json' => json_encode(['booking_id' => $bookingId]),
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        if (Schema::hasTable('web_customer_notifications')) {
            $this->insertIfMissing('web_customer_notifications', [
                'booking_id' => $bookingId,
                'user_id' => $userId,
                'type' => 'direct_engagement_created',
            ], [
                'merchant_id' => $merchantId,
                'user_id' => $userId,
                'booking_id' => $bookingId,
                'type' => 'direct_engagement_created',
                'title' => 'Request sent',
                'body' => 'Waiting for '.$provider['name'].' to respond.',
                'data_json' => json_encode(['booking_id' => $bookingId]),
                'is_read' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        if (Schema::hasTable('web_contact_reveals')) {
            $this->insertIfMissing('web_contact_reveals', [
                'booking_id' => $bookingId,
                'user_id' => $userId,
            ], [
                'booking_id' => $bookingId,
                'user_id' => $userId,
                'driver_id' => $provider['id'],
                'phone_last4' => substr((string) (200000 + $provider['id']), -4),
                'ip' => '127.0.0.1',
                'user_agent' => 'FixCycle demo seeder',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $bookingId;
    }

    private function seedNoShowCases(array $providers, array $customers): void
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            return;
        }
        $cases = [
            ['booking' => 'DEMOJ-00006', 'status' => 'disputed', 'reason' => 'Customer reports provider did not arrive.', 'response' => 'I was on my way and delayed by traffic.', 'reported_arrival' => 1],
            ['booking' => 'DEMOJ-00007', 'status' => 'penalized', 'reason' => 'Provider did not arrive at the agreed time.', 'response' => 'No response submitted.', 'reported_arrival' => 0],
        ];
        foreach ($cases as $index => $case) {
            $booking = DB::table('bookings')->where('merchant_booking_id', $case['booking'])->first();
            if (!$booking) {
                continue;
            }
            $reportId = $this->upsertBy('provider_no_show_reports', ['booking_id' => $booking->id], [
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'driver_id' => $booking->driver_id,
                'reason' => $case['reason'],
                'status' => $case['status'],
                'provider_response' => $case['response'],
                'provider_responded_at' => $index === 0 ? now()->subHours(3) : null,
                'response_due_at' => now()->subHour(),
                'reported_arrival' => $case['reported_arrival'],
                'reporter_flagged' => $index === 1 ? 1 : 0,
                'resolved_at' => $index === 1 ? now()->subHours(2) : null,
                'resolution_note' => $index === 1 ? 'Penalty applied after review.' : null,
                'created_at' => now()->subHours(6),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('provider_reliability_events')) {
                $this->insertIfMissing('provider_reliability_events', [
                    'booking_id' => $booking->id,
                    'event_type' => 'no_show',
                ], [
                    'driver_id' => $booking->driver_id,
                    'booking_id' => $booking->id,
                    'event_type' => 'no_show',
                    'severity' => 4,
                    'meta_json' => json_encode(['source' => 'demo', 'status' => $case['status']]),
                    'occurred_at' => now()->subHours(6),
                    'is_active' => $index === 1 ? 1 : 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($index !== 1) {
                continue;
            }
            $penaltyId = $this->upsertBy('provider_penalties', [
                'booking_id' => $booking->id,
                'type' => 'no_show',
            ], [
                'driver_id' => $booking->driver_id,
                'booking_id' => $booking->id,
                'no_show_report_id' => $reportId,
                'type' => 'no_show',
                'stars' => 2,
                'reason' => 'Confirmed no-show.',
                'status' => 'active',
                'created_at' => now()->subHours(2),
                'updated_at' => now(),
            ]);
            if (Schema::hasTable('provider_reviews')) {
                $reviewId = $this->upsertBy('provider_reviews', ['booking_id' => $booking->id], [
                    'booking_id' => $booking->id,
                    'driver_id' => $booking->driver_id,
                    'user_id' => $booking->user_id,
                    'rating' => 2,
                    'review' => 'Provider did not arrive for the booking.',
                    'is_visible' => 1,
                    'source' => 'penalty',
                    'penalty_type' => 'no_show',
                    'penalty_id' => $penaltyId,
                    'penalty_applied_at' => now()->subHours(2),
                    'is_auto' => 1,
                    'created_at' => now()->subHours(2),
                    'updated_at' => now(),
                ]);
                if (Schema::hasTable('booking_ratings')) {
                    $this->upsertBy('booking_ratings', ['booking_id' => $booking->id], [
                        'booking_id' => $booking->id,
                        'user_id' => $booking->user_id,
                        'provider_id' => $booking->driver_id,
                        'user_rating_points' => json_encode(['driver_rating' => 2, 'source' => 'penalty']),
                        'provider_review_id' => $reviewId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function seedScores(array $providers): void
    {
        if (!Schema::hasTable('provider_credibility_scores')) {
            return;
        }
        foreach ($providers as $index => $provider) {
            $reliability = 70 + ($index % 30);
            $this->upsertBy('provider_credibility_scores', ['driver_id' => $provider['id']], [
                'driver_id' => $provider['id'],
                'average_rating' => $provider['rating'],
                'bayesian_rating' => round(($provider['rating'] * 4 + 3.8) / 5, 2),
                'ratings_count' => $provider['review_count'],
                'completed_jobs_count' => $provider['jobs'],
                'cancelled_jobs_count' => $index % 4,
                'completion_rate' => 82 + ($index % 18),
                'response_rate' => 70 + ($index % 30),
                'badge' => $provider['badge'],
                'last_calculated_at' => now(),
                'meta_json' => json_encode([
                    'reliability_percent' => $reliability,
                    'on_time_percent' => 78 + ($index % 22),
                    'no_show_rate' => round(($index % 5) / 10, 2),
                    'average_response_minutes' => 8 + ($index % 20),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function upsertBy(string $table, array $key, array $data): int
    {
        $query = DB::table($table);
        foreach ($key as $column => $value) {
            $query->where($column, $value);
        }
        $id = $query->value('id');
        $row = $this->filtered($table, $data);
        if (Schema::hasColumn($table, 'updated_at')) {
            $row['updated_at'] = $row['updated_at'] ?? now();
        }
        if ($id) {
            unset($row['created_at']);
            DB::table($table)->where('id', $id)->update($row);
            return (int) $id;
        }
        if (Schema::hasColumn($table, 'created_at')) {
            $row['created_at'] = $row['created_at'] ?? now();
        }
        if (Schema::hasColumn($table, 'updated_at')) {
            $row['updated_at'] = $row['updated_at'] ?? now();
        }

        return (int) DB::table($table)->insertGetId($row);
    }

    private function insertIfMissing(string $table, array $key, array $data): void
    {
        $query = DB::table($table);
        foreach ($key as $column => $value) {
            $query->where($column, $value);
        }
        if ($query->exists()) {
            return;
        }
        $row = $this->filtered($table, $data);
        if (Schema::hasColumn($table, 'created_at')) {
            $row['created_at'] = $row['created_at'] ?? now();
        }
        if (Schema::hasColumn($table, 'updated_at')) {
            $row['updated_at'] = $row['updated_at'] ?? now();
        }
        DB::table($table)->insert($row);
    }

    private function filtered(string $table, array $data): array
    {
        $columns = Schema::getColumnListing($table);

        return collect($data)->only($columns)->all();
    }
}
