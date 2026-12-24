<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProviderDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private array $createdTables = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema('users', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('UserName')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        $this->createSchema('drivers', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('profile_image')->nullable();
            $table->decimal('rating', 10, 1)->nullable();
            $table->integer('total_trips')->nullable();
            $table->integer('driver_admin_status')->default(1);
            $table->integer('driver_delete')->default(0);
            $table->decimal('provider_service_lat', 10, 7)->nullable();
            $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->decimal('provider_service_radius_km', 10, 2)->nullable();
            $table->string('provider_headline')->nullable();
            $table->text('provider_bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->text('provider_skills')->nullable();
            $table->text('languages_known')->nullable();
            $table->text('provider_credentials_notes')->nullable();
            $table->string('provider_verified_badge')->nullable();
            $table->decimal('provider_reliability_score', 10, 1)->nullable();
            $table->integer('provider_profile_completeness')->default(100);
            $table->string('provider_onboarding_status')->nullable();
            $table->boolean('provider_can_receive_requests')->default(false);
            $table->boolean('is_active_now')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('active_since_at')->nullable();
            $table->boolean('share_live_location')->default(false);
            $table->decimal('wallet_money', 10, 2)->default(0);
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('bookings', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->unsignedInteger('segment_id')->default(1);
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('service_type_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->string('booking_type')->default('1');
            $table->string('pickup_latitude')->nullable();
            $table->string('pickup_longitude')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('estimate_bill')->nullable();
            $table->text('additional_notes')->nullable();
            $table->longText('additional_information')->nullable();
            $table->date('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('provider_substatus')->nullable();
            $table->timestamps();
        });

        $this->createSchema('segments', function ($table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        $this->createSchema('segment_translations', function ($table) {
            $table->id();
            $table->unsignedBigInteger('segment_id')->nullable();
            $table->unsignedInteger('merchant_id')->nullable();
            $table->string('locale', 20)->nullable();
            $table->string('name')->nullable();
        });

        $this->createSchema('service_types', function ($table) {
            $table->id();
            $table->string('serviceName')->nullable();
            $table->timestamps();
        });

        $this->createSchema('service_translations', function ($table) {
            $table->id();
            $table->unsignedBigInteger('service_type_id')->nullable();
            $table->unsignedInteger('merchant_id')->nullable();
            $table->string('locale', 20)->nullable();
            $table->string('name')->nullable();
        });

        $this->createSchema('provider_notifications', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_reviews', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->text('review')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->boolean('is_visible')->default(true);
            $table->json('rating_tags')->nullable();
            $table->string('source', 30)->default('customer');
            $table->text('provider_reply')->nullable();
            $table->timestamp('provider_replied_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_credibility_scores', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id')->unique();
            $table->decimal('average_rating', 10, 2)->nullable();
            $table->decimal('bayesian_rating', 10, 2)->nullable();
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedInteger('completed_jobs_count')->default(0);
            $table->string('badge', 40)->nullable();
            $table->decimal('completion_rate', 5, 2)->nullable();
            $table->unsignedInteger('response_rate')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_no_show_reports', function ($table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('provider_response')->nullable();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_penalties', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('type', 40);
            $table->unsignedTinyInteger('stars')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('active');
            $table->text('appeal_note')->nullable();
            $table->timestamps();
        });

        $this->createSchema('booking_transactions', function ($table) {
            $table->id();
            $table->unsignedInteger('booking_id')->nullable();
            $table->string('driver_earning')->nullable();
            $table->timestamp('deleted_at')->nullable();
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

    public function test_dashboard_aggregates_ratings_earnings_notifications_and_private_history(): void
    {
        $provider = $this->makeProvider();
        $customer = $this->makeUser('Anita', 'Mwila');

        $completed = $this->makeBooking([
            'dispatch_mode' => 'direct_engage',
            'driver_id' => $provider->id,
            'user_id' => $customer->id,
            'booking_status' => ProviderJobStatus::COMPLETED,
            'estimate_bill' => '150',
            'additional_information' => json_encode(['web_request' => ['category' => 'Electrical repair']]),
        ]);

        $this->makeBooking([
            'dispatch_mode' => 'web_bid',
            'driver_id' => null,
            'user_id' => $customer->id,
            'booking_status' => ProviderJobStatus::REQUESTED,
            'pickup_latitude' => null,
            'pickup_longitude' => null,
        ]);

        DB::table('provider_reviews')->insert([
            'user_id' => $customer->id,
            'driver_id' => $provider->id,
            'booking_id' => $completed->id,
            'review' => 'Arrived on time and fixed the socket.',
            'rating' => 5,
            'is_visible' => true,
            'source' => 'customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('provider_credibility_scores')->insert([
            'driver_id' => $provider->id,
            'average_rating' => 5,
            'bayesian_rating' => 4.7,
            'ratings_count' => 1,
            'badge' => 'Trusted',
            'meta_json' => json_encode([
                'reliability_percent' => 96,
                'on_time_percent' => 100,
                'no_show_rate' => 0,
                'response_time_minutes' => 12,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('booking_transactions')->insert([
            'booking_id' => $completed->id,
            'driver_earning' => '150',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('provider_notifications')->insert([
            'driver_id' => $provider->id,
            'booking_id' => $completed->id,
            'type' => 'rating_received',
            'title' => 'You received a new rating',
            'body' => 'A customer rated your completed engagement 5 stars.',
            'data_json' => json_encode(['rating' => 5]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dashboard = app(ProviderDashboardService::class)->build($provider->fresh());

        $this->assertEquals(5.0, $dashboard['overall_rating']);
        $this->assertSame(1, $dashboard['rating_distribution'][5]);
        $this->assertEquals(96, $dashboard['reliability_percent']);
        $this->assertEquals(150.0, $dashboard['earnings']['today']);
        $this->assertEquals(150.0, $dashboard['earnings']['total']);
        $this->assertSame('transactions', $dashboard['earnings']['source']);
        $this->assertSame(1, $dashboard['unread_notifications']);
        $this->assertSame(1, $dashboard['available_requests']);
        $this->assertCount(1, $dashboard['client_history']);
        $this->assertSame('Anita Mwila', $dashboard['client_history'][0]['customer_name']);
        $this->assertStringContainsString('Arrived on time', $dashboard['latest_review']['text']);

        $this->actingAs($provider->fresh(), 'provider')
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('New engagement requests')
            ->assertSee('Earnings summary')
            ->assertSee('Private client history')
            ->assertSee('Anita Mwila')
            ->assertSee('Arrived on time and fixed the socket.')
            ->assertSee('150.00');
    }

    public function test_dashboard_shows_pending_no_show_report_with_respond_action(): void
    {
        $provider = $this->makeProvider();
        $customer = $this->makeUser('Chileshe', 'Banda');
        $booking = $this->makeBooking([
            'dispatch_mode' => 'direct_engage',
            'driver_id' => $provider->id,
            'user_id' => $customer->id,
            'booking_status' => ProviderJobStatus::COMPLETED,
        ]);

        DB::table('provider_no_show_reports')->insert([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'driver_id' => $provider->id,
            'reason' => 'My customer says I did not arrive.',
            'status' => 'pending',
            'response_due_at' => now()->addHours(20),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reportId = (int) DB::table('provider_no_show_reports')->value('id');

        $this->actingAs($provider->fresh(), 'provider')
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Pending no-show reports')
            ->assertSee('Report #' . $reportId)
            ->assertSee('Respond');
    }

    public function test_today_jobs_exclude_bookings_scheduled_for_another_day(): void
    {
        $provider = $this->makeProvider();
        $customer = $this->makeUser('Mwaka', 'Phiri');

        $today = $this->makeBooking([
            'dispatch_mode' => 'direct_engage',
            'driver_id' => $provider->id,
            'user_id' => $customer->id,
            'booking_status' => ProviderJobStatus::ACCEPTED,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->makeBooking([
            'dispatch_mode' => 'direct_engage',
            'driver_id' => $provider->id,
            'user_id' => $customer->id,
            'booking_status' => ProviderJobStatus::ACCEPTED,
            'later_booking_date' => now()->addDay()->toDateString(),
            'later_booking_time' => '10:00',
            'created_at' => now()->subDays(2),
            'updated_at' => now(),
        ]);

        $dashboard = app(ProviderDashboardService::class)->build($provider->fresh());

        $this->assertCount(1, $dashboard['today_jobs']);
        $this->assertSame($today->id, $dashboard['today_jobs'][0]['id']);
    }

    private function createSchema(string $table, callable $callback): void
    {
        Schema::dropIfExists($table);
        Schema::create($table, $callback);
        $this->createdTables[] = $table;
    }

    private function makeProvider(): Driver
    {
        $data = [
            'merchant_id' => 1,
            'merchant_driver_id' => Str::random(10),
            'first_name' => 'Prov',
            'last_name' => 'Dashboard',
            'email' => 'provider.' . Str::random(8) . '@example.test',
            'phoneNumber' => '+260971' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT),
            'profile_image' => '',
            'rating' => 4.8,
            'total_trips' => 12,
            'driver_admin_status' => 1,
            'driver_delete' => 0,
            'provider_reliability_score' => 96,
            'provider_profile_completeness' => 100,
            'provider_onboarding_status' => 'approved',
            'provider_can_receive_requests' => true,
            'is_active_now' => false,
            'last_seen_at' => now(),
            'wallet_money' => 250,
            'country_area_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return Driver::findOrFail(DB::table('drivers')->insertGetId($data));
    }

    private function makeUser(string $firstName, string $lastName): User
    {
        $data = [
            'merchant_id' => 1,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'UserPhone' => '+260975' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT),
            'email' => strtolower($firstName) . '.' . Str::random(8) . '@example.test',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return User::findOrFail(DB::table('users')->insertGetId($data));
    }

    private function makeBooking(array $overrides = []): Booking
    {
        $data = array_merge([
            'merchant_id' => 1,
            'segment_id' => 1,
            'user_id' => 1,
            'driver_id' => null,
            'country_area_id' => 1,
            'booking_status' => ProviderJobStatus::REQUESTED,
            'booking_type' => '1',
            'pickup_latitude' => -15.4167,
            'pickup_longitude' => 28.2833,
            'pickup_location' => 'Lusaka',
            'estimate_bill' => '80',
            'additional_information' => json_encode(['web_request' => ['category' => 'Home service']]),
            'dispatch_mode' => 'web_bid',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        return Booking::findOrFail(DB::table('bookings')->insertGetId($data));
    }
}
