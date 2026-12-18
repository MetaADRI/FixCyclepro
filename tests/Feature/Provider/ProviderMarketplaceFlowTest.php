<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderCredibilityService;
use App\Services\Provider\ProviderDiscoveryService;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Provider\ProviderRatingService;
use App\Services\Web\WebEngagementService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProviderMarketplaceFlowTest extends TestCase
{
    private array $createdTables = [];

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->unsignedInteger('user_merchant_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('PhoneVerified')->default('0');
            $table->tinyInteger('signup_status')->default(0);
            $table->string('UserStatus')->default('1');
            $table->integer('user_delete')->nullable();
            $table->string('unique_number')->nullable();
            $table->string('ReferralCode')->nullable();
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('service_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('city')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->decimal('default_radius_km', 10, 2)->nullable();
            $table->decimal('max_radius_km', 10, 2)->nullable();
            $table->decimal('min_lat', 10, 7)->nullable();
            $table->decimal('max_lat', 10, 7)->nullable();
            $table->decimal('min_lng', 10, 7)->nullable();
            $table->decimal('max_lng', 10, 7)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        $this->createSchema('service_area_neighbourhoods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_area_id');
            $table->string('name');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        $this->createSchema('segments', function (Blueprint $table) {
            $table->id();
            $table->string('slag')->nullable();
            $table->string('name');
            $table->tinyInteger('is_coming_soon')->default(0);
            $table->timestamps();
        });

        $this->createSchema('service_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('segment_id');
            $table->string('serviceName');
            $table->tinyInteger('serviceStatus')->default(1);
            $table->tinyInteger('type')->default(1);
            $table->timestamps();
        });

        $this->createSchema('drivers', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_image')->default('');
            $table->decimal('rating', 10, 1)->nullable();
            $table->integer('total_rating')->nullable();
            $table->integer('total_trips')->nullable();
            $table->integer('driver_admin_status')->default(1);
            $table->integer('driver_delete')->nullable();
            $table->boolean('provider_can_receive_requests')->default(true);
            $table->boolean('is_active_now')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('active_since_at')->nullable();
            $table->boolean('share_live_location')->default(false);
            $table->string('location_source')->nullable();
            $table->decimal('provider_service_lat', 10, 7)->nullable();
            $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->decimal('provider_service_radius_km', 10, 2)->nullable();
            $table->decimal('provider_reliability_score', 10, 1)->nullable();
            $table->string('provider_headline')->nullable();
            $table->text('provider_bio')->nullable();
            $table->string('provider_verified_badge')->nullable();
            $table->timestamp('is_suspended')->nullable();
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('driver_service_type', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('segment_id');
            $table->unsignedBigInteger('service_type_id');
            $table->timestamps();
        });

        $this->createSchema('driver_segment', function (Blueprint $table) {
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('segment_id');
        });

        $this->createSchema('provider_service_offerings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('segment_id')->nullable();
            $table->unsignedBigInteger('service_type_id')->nullable();
            $table->string('custom_service_name')->nullable();
            $table->string('pricing_mode')->nullable();
            $table->decimal('price_amount', 10, 2)->nullable();
            $table->decimal('price_from', 10, 2)->nullable();
            $table->decimal('price_to', 10, 2)->nullable();
            $table->string('pricing_unit')->nullable();
            $table->string('currency', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('approval_status')->nullable();
            $table->timestamps();
        });

        $this->createSchema('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('merchant_booking_id')->nullable();
            $table->unsignedBigInteger('segment_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('service_type_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->text('booking_status_history')->nullable();
            $table->integer('booking_type')->default(1);
            $table->string('booking_timestamp')->nullable();
            $table->string('pickup_latitude')->nullable();
            $table->string('pickup_longitude')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('estimate_bill')->nullable();
            $table->integer('platform')->default(2);
            $table->text('additional_notes')->nullable();
            $table->longText('additional_information')->nullable();
            $table->date('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('provider_substatus')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('auto_confirm_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->json('channel_status_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_customer_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_contact_reveals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('driver_id');
            $table->string('phone_last4', 4)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable()->unique();
            $table->text('review')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('provider_reply')->nullable();
            $table->timestamp('provider_replied_at')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedTinyInteger('original_rating')->nullable();
            $table->text('rating_reason')->nullable();
            $table->json('rating_tags')->nullable();
            $table->string('source', 30)->default('customer');
            $table->boolean('is_auto')->default(false);
            $table->timestamps();
        });

        $this->createSchema('booking_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->string('user_rating_points')->nullable();
            $table->text('user_comment')->nullable();
            $table->unsignedBigInteger('provider_review_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_credibility_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->unique();
            $table->decimal('average_rating', 10, 2)->nullable();
            $table->decimal('bayesian_rating', 10, 2)->nullable();
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedInteger('completed_jobs_count')->default(0);
            $table->unsignedInteger('cancelled_jobs_count')->default(0);
            $table->decimal('completion_rate', 10, 1)->nullable();
            $table->unsignedInteger('response_rate')->default(0);
            $table->string('badge', 40)->nullable();
            $table->timestamp('last_calculated_at')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_reliability_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('event_type', 40);
            $table->unsignedTinyInteger('severity')->default(0);
            $table->unsignedInteger('minutes_value')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at');
            $table->boolean('is_active')->default(true);
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique(['booking_id', 'event_type']);
        });

        $this->createSchema('provider_no_show_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('driver_id');
            $table->string('status', 30)->default('pending');
            $table->timestamps();
        });

        $this->createSchema('provider_penalties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('type', 40);
            $table->unsignedTinyInteger('stars')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdTables) as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_discovery_filters_by_service_area_radius_and_heartbeat(): void
    {
        $data = $this->createDiscoveryData();

        $response = $this->getJson(route('web.discover.providers').'?'.http_build_query([
            'lat' => -15.4167,
            'lng' => 28.2833,
            'radius_km' => 10,
            'service_type_id' => $data['electrician']->id,
        ]));

        $response->assertOk()->assertJsonPath('ok', true);
        $ids = collect($response->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertContains((int) $data['near']->id, $ids);
        $this->assertNotContains((int) $data['stale']->id, $ids);
        $this->assertNotContains((int) $data['offline']->id, $ids);
        $this->assertNotContains((int) $data['outsideRadius']->id, $ids);
        $this->assertNotContains((int) $data['outsideArea']->id, $ids);

        $outside = $this->getJson(route('web.discover.providers').'?'.http_build_query([
            'lat' => -12.9587,
            'lng' => 28.6366,
            'radius_km' => 10,
        ]));
        $outside->assertOk()->assertJsonPath('ok', true)->assertJsonPath('data', []);
        $this->assertNotNull($outside->json('message'));

        $withOffline = $this->getJson(route('web.discover.providers').'?'.http_build_query([
            'lat' => -15.4167,
            'lng' => 28.2833,
            'radius_km' => 10,
            'service_type_id' => $data['electrician']->id,
            'include_offline' => 1,
        ]));
        $offlineIds = collect($withOffline->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains((int) $data['offline']->id, $offlineIds);

        $smallRadius = $this->getJson(route('web.discover.providers').'?'.http_build_query([
            'lat' => -15.4167,
            'lng' => 28.2833,
            'radius_km' => 2,
            'service_type_id' => $data['electrician']->id,
        ]));
        $smallIds = collect($smallRadius->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains((int) $data['near']->id, $smallIds);
        $this->assertNotContains((int) $data['further']->id, $smallIds);
    }

    public function test_swipe_list_endpoint_returns_public_provider_cards_sorted_by_rating(): void
    {
        $data = $this->createDiscoveryData();

        $response = $this->getJson(route('web.discover.providers').'?'.http_build_query([
            'lat' => -15.4167,
            'lng' => 28.2833,
            'radius_km' => 10,
            'service_type_id' => $data['electrician']->id,
            'sort' => 'rating',
        ]));

        $response->assertOk();
        $providers = $response->json('data');
        $this->assertNotEmpty($providers);
        $this->assertSame((int) $data['topRated']->id, (int) $providers[0]['id']);
        foreach (['id', 'name', 'photo', 'rating', 'review_count', 'distance_km', 'lat', 'lng', 'price_from', 'badge', 'reliability_percent'] as $key) {
            $this->assertArrayHasKey($key, $providers[0]);
        }
        $this->assertArrayNotHasKey('phone', $providers[0]);
        $this->assertArrayNotHasKey('email', $providers[0]);
    }

    public function test_phone_is_hidden_until_engagement_and_public_profile_never_shows_clients(): void
    {
        $data = $this->createDiscoveryData();
        $service = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $customer = $this->newUser(['first_name' => 'Secret', 'last_name' => 'CustomerName']);
        $provider = $data['near'];

        $booking = $service->create($this->engagementData($provider, $data['electrician']), $customer);
        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 20]);
        $arrived = $lifecycle->transition($provider, $accepted, 'arrived', null, ['lat' => -15.4168, 'lng' => 28.2834]);
        $started = $lifecycle->transition($provider, $arrived, 'started');
        $completed = $lifecycle->transition($provider, $started, 'completed');
        $confirmed = $service->confirm($completed->fresh(), $customer);
        app(ProviderRatingService::class)->rate($confirmed, $customer, ['rating' => 5, 'reason' => 'Excellent service.']);

        $profile = $this->get('/app/providers/'.$provider->id.'?lat=-15.4167&lng=28.2833');
        $profile->assertOk();
        $profile->assertDontSee('Secret CustomerName');
        $profile->assertDontSee((string) $provider->phoneNumber);
        $profile->assertSee('Near');

        $payload = $service->payload($booking->fresh(), true);
        $this->assertArrayNotHasKey('phone', $payload);

        $freshBooking = $booking->fresh();
        DB::table('bookings')->where('id', $freshBooking->id)->update([
            'booking_status' => ProviderJobStatus::ACCEPTED,
            'provider_substatus' => ProviderJobStatus::PROVIDER_ACCEPTED,
        ]);
        $contact = $service->contactReveal($freshBooking->fresh(), $customer);
        $this->assertSame($provider->phoneNumber, $contact['phone']);
    }

    public function test_end_to_end_discovery_engagement_completion_rating_updates_score(): void
    {
        $data = $this->createDiscoveryData();
        $customer = $this->newUser(['first_name' => 'EndToEnd']);
        $discovery = app(ProviderDiscoveryService::class);
        $result = $discovery->findActiveProviders([
            'lat' => -15.4167,
            'lng' => 28.2833,
            'radius_km' => 10,
            'service_type_id' => $data['electrician']->id,
            'sort' => 'rating',
        ]);
        $this->assertNotEmpty($result['providers']);
        $this->assertSame((int) $data['topRated']->id, (int) $result['providers'][0]['id']);

        $provider = Driver::findOrFail((int) $result['providers'][0]['id']);
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $ratings = app(ProviderRatingService::class);

        $booking = $engagements->create($this->engagementData($provider, $data['electrician']), $customer);
        $this->assertSame(ProviderJobStatus::REQUESTED, (int) $booking->booking_status);
        $this->assertSame('direct_engage', $booking->dispatch_mode);

        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 15]);
        $arrived = $lifecycle->transition($provider, $accepted, 'arrived', null, ['lat' => -15.4168, 'lng' => 28.2834]);
        $started = $lifecycle->transition($provider, $arrived, 'started');
        $completed = $lifecycle->transition($provider, $started, 'completed');
        $confirmed = $engagements->confirm($completed->fresh(), $customer);
        $review = $ratings->rate($confirmed, $customer, ['rating' => 5, 'reason' => 'Great electrician.']);

        $score = app(ProviderCredibilityService::class)->score((int) $provider->id);
        $this->assertSame(1, (int) $score['ratings_count']);
        $this->assertEquals(5, (float) $score['average_rating']);
        $this->assertDatabaseHas('provider_reviews', [
            'id' => $review->id,
            'driver_id' => $provider->id,
            'rating' => 5,
        ]);
        $this->assertDatabaseHas('booking_ratings', [
            'booking_id' => $booking->id,
            'provider_review_id' => $review->id,
        ]);
    }

    private function createDiscoveryData(): array
    {
        DB::table('service_areas')->insert([
            'name' => 'Lusaka',
            'slug' => 'lusaka',
            'city' => 'Lusaka',
            'center_lat' => -15.4167,
            'center_lng' => 28.2833,
            'default_radius_km' => 10,
            'max_radius_km' => 30,
            'min_lat' => -15.6500,
            'max_lat' => -15.2000,
            'min_lng' => 28.0500,
            'max_lng' => 28.5500,
            'is_enabled' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $segmentId = DB::table('segments')->insertGetId([
            'slag' => 'HOME_REPAIR',
            'name' => 'Home repair',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $electricianId = DB::table('service_types')->insertGetId([
            'segment_id' => $segmentId,
            'serviceName' => 'Electrician',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $plumberId = DB::table('service_types')->insertGetId([
            'segment_id' => $segmentId,
            'serviceName' => 'Plumber',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $electrician = DB::table('service_types')->where('id', $electricianId)->first();
        $plumber = DB::table('service_types')->where('id', $plumberId)->first();

        $near = $this->newProvider('Near', 4.8, -15.4167, 28.2833, true, now());
        $topRated = $this->newProvider('TopRated', 4.9, -15.4180, 28.2900, true, now());
        $stale = $this->newProvider('Stale', 4.7, -15.4190, 28.2920, true, now()->subMinutes(35));
        $offline = $this->newProvider('Offline', 4.6, -15.4200, 28.2950, false, now()->subMinutes(12));
        $outsideRadius = $this->newProvider('OutsideRadius', 4.5, -15.5500, 28.3200, true, now());
        $outsideArea = $this->newProvider('OutsideArea', 4.4, -12.9587, 28.6366, true, now());
        $further = $this->newProvider('Further', 4.3, -15.4700, 28.3300, true, now());
        $plumberNear = $this->newProvider('Plumber', 4.2, -15.4170, 28.2840, true, now());

        $this->attachService($near, $electrician, 150);
        $this->attachService($topRated, $electrician, 220);
        $this->attachService($stale, $electrician, 180);
        $this->attachService($offline, $electrician, 140);
        $this->attachService($outsideRadius, $electrician, 160);
        $this->attachService($outsideArea, $electrician, 170);
        $this->attachService($further, $electrician, 190);
        $this->attachService($plumberNear, $plumber, 120);

        return compact(
            'electrician',
            'plumber',
            'near',
            'topRated',
            'stale',
            'offline',
            'outsideRadius',
            'outsideArea',
            'further',
            'plumberNear'
        );
    }

    private function attachService(Driver $provider, object $serviceType, float $price): void
    {
        DB::table('driver_service_type')->insert([
            'driver_id' => $provider->id,
            'segment_id' => $serviceType->segment_id,
            'service_type_id' => $serviceType->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('driver_segment')->insert([
            'driver_id' => $provider->id,
            'segment_id' => $serviceType->segment_id,
        ]);
        DB::table('provider_service_offerings')->insert([
            'driver_id' => $provider->id,
            'segment_id' => $serviceType->segment_id,
            'service_type_id' => $serviceType->id,
            'custom_service_name' => $serviceType->serviceName,
            'pricing_mode' => 'fixed',
            'price_amount' => $price,
            'price_from' => $price,
            'price_to' => $price + 50,
            'pricing_unit' => 'job',
            'currency' => 'ZMW',
            'is_active' => true,
            'approval_status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function newUser(array $overrides = []): User
    {
        $this->sequence++;
        $data = array_merge([
            'merchant_id' => 1,
            'user_merchant_id' => 1,
            'first_name' => 'Customer',
            'last_name' => 'Demo',
            'UserPhone' => '+260971000001',
            'email' => 'customer.'.Str::lower(Str::random(10)).'@example.test',
            'password' => bcrypt('Password123!'),
            'PhoneVerified' => '1',
            'signup_status' => 2,
            'UserStatus' => '1',
            'user_delete' => null,
            'unique_number' => Str::random(12),
            'ReferralCode' => Str::random(8),
            'country_area_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        return User::findOrFail(DB::table('users')->insertGetId($data));
    }

    private function newProvider(string $name, float $rating, float $lat, float $lng, bool $active, $lastSeen): Driver
    {
        $this->sequence++;
        $data = [
            'merchant_id' => 1,
            'first_name' => $name,
            'last_name' => 'Provider',
            'email' => Str::lower($name).'.'.$this->sequence.'@example.test',
            'password' => bcrypt('Password123!'),
            'phoneNumber' => '+2609770'.str_pad((string) (10000 + $this->sequence), 5, '0', STR_PAD_LEFT),
            'phone' => '+2609770'.str_pad((string) (10000 + $this->sequence), 5, '0', STR_PAD_LEFT),
            'profile_image' => '',
            'rating' => $rating,
            'total_rating' => 12,
            'total_trips' => 24,
            'driver_admin_status' => 1,
            'driver_delete' => 0,
            'provider_can_receive_requests' => true,
            'is_active_now' => $active,
            'last_seen_at' => $lastSeen,
            'active_since_at' => $active ? now()->subMinutes(3) : null,
            'share_live_location' => false,
            'location_source' => 'base',
            'provider_service_lat' => $lat,
            'provider_service_lng' => $lng,
            'provider_service_radius_km' => 10,
            'provider_reliability_score' => 90,
            'provider_headline' => $name.' services',
            'provider_bio' => 'Demo provider.',
            'provider_verified_badge' => 'Verified',
            'country_area_id' => 1,
            'created_at' => now()->subMonths(2),
            'updated_at' => now(),
        ];

        return Driver::findOrFail(DB::table('drivers')->insertGetId($data));
    }

    private function engagementData(Driver $provider, object $serviceType): array
    {
        return [
            'provider_id' => $provider->id,
            'service_type_id' => $serviceType->id,
            'segment_id' => $serviceType->segment_id,
            'description' => 'Fix the kitchen socket.',
            'job_location' => 'Cairo Road, Lusaka',
            'job_latitude' => -15.4167,
            'job_longitude' => 28.2833,
            'shortlist' => [],
        ];
    }

    private function createSchema(string $table, callable $callback): void
    {
        Schema::dropIfExists($table);
        Schema::create($table, $callback);
        $this->createdTables[] = $table;
    }
}
