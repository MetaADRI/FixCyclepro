<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Driver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderRequestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_provider_requests(): void
    {
        $this->get(route('provider.requests.index'))
            ->assertRedirect(route('provider.login'));
    }

    public function test_feed_returns_only_matching_web_bid_requests(): void
    {
        $provider = $this->makeProvider();
        $matching = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => -15.410,
            'pickup_longitude' => 28.310,
        ]);
        $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'dispatch_mode' => 'legacy_first_accept',
        ]);
        $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'booking_status' => ProviderJobStatus::ACCEPTED,
            'driver_id' => 99,
        ]);
        $this->makeBooking([
            'merchant_id' => 999,
        ]);
        $alreadyBid = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
        ]);
        DB::table('booking_request_drivers')->insert([
            'booking_id' => $alreadyBid,
            'driver_id' => $provider->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($provider, 'provider')
            ->getJson(route('provider.requests.feed'));

        $response->assertOk()
            ->assertJsonCount(1, 'requests')
            ->assertJsonPath('requests.0.id', $matching);
    }

    public function test_show_hides_unmatched_requests_but_allows_existing_bid(): void
    {
        $provider = $this->makeProvider();
        $matching = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => -15.410,
            'pickup_longitude' => 28.310,
        ]);
        $legacy = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'dispatch_mode' => 'legacy_first_accept',
        ]);
        $otherMerchant = $this->makeBooking([
            'merchant_id' => 999,
        ]);
        $withBid = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => 40.0,
            'pickup_longitude' => 40.0,
        ]);
        DB::table('booking_request_drivers')->insert([
            'booking_id' => $withBid,
            'driver_id' => $provider->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($provider, 'provider')
            ->get(route('provider.requests.show', $matching))
            ->assertOk()
            ->assertSee('Electrical');

        $this->actingAs($provider, 'provider')
            ->get(route('provider.requests.show', $legacy))
            ->assertNotFound();

        $this->actingAs($provider, 'provider')
            ->get(route('provider.requests.show', $otherMerchant))
            ->assertNotFound();

        $this->actingAs($provider, 'provider')
            ->get(route('provider.requests.show', $withBid))
            ->assertOk();
    }

    public function test_geo_radius_and_onboarding_gate_matching(): void
    {
        $provider = $this->makeProvider([
            'provider_service_lat' => 0,
            'provider_service_lng' => 0,
            'provider_service_radius_km' => 20,
            'country_area_id' => 10,
        ]);
        $near = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => 0.010,
            'pickup_longitude' => 0.010,
        ]);
        $far = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => 1,
            'pickup_longitude' => 1,
        ]);
        $noCoordsSameArea = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'pickup_latitude' => null,
            'pickup_longitude' => null,
            'country_area_id' => 10,
        ]);

        $response = $this->actingAs($provider, 'provider')
            ->getJson(route('provider.requests.feed'));

        $response->assertOk()->assertJsonCount(2, 'requests');
        $ids = collect($response->json('requests'))->pluck('id')->all();
        $this->assertContains($near, $ids);
        $this->assertContains($noCoordsSameArea, $ids);
        $this->assertNotContains($far, $ids);

        $provider->provider_can_receive_requests = 0;
        $provider->save();

        $this->actingAs($provider, 'provider')
            ->getJson(route('provider.requests.feed'))
            ->assertOk()
            ->assertJsonCount(0, 'requests');
    }

    private function makeProvider(array $attrs = []): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = 1;
        $driver->first_name = 'Prov';
        $driver->email = 'provider.' . uniqid() . '@example.com';
        $driver->phoneNumber = '+260970000001';
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->driver_delete = null;
        $driver->provider_can_receive_requests = $attrs['provider_can_receive_requests'] ?? 1;
        $driver->provider_service_lat = $attrs['provider_service_lat'] ?? -15.400;
        $driver->provider_service_lng = $attrs['provider_service_lng'] ?? 28.300;
        $driver->provider_service_radius_km = $attrs['provider_service_radius_km'] ?? 20;
        $driver->country_area_id = $attrs['country_area_id'] ?? null;
        $driver->save();

        return $driver;
    }

    private function makeBooking(array $attrs = []): int
    {
        return (int) DB::table('bookings')->insertGetId([
            'merchant_id' => $attrs['merchant_id'] ?? 1,
            'driver_id' => $attrs['driver_id'] ?? null,
            'segment_id' => $attrs['segment_id'] ?? null,
            'service_type_id' => $attrs['service_type_id'] ?? null,
            'country_area_id' => $attrs['country_area_id'] ?? null,
            'dispatch_mode' => $attrs['dispatch_mode'] ?? 'web_bid',
            'booking_status' => $attrs['booking_status'] ?? ProviderJobStatus::REQUESTED,
            'booking_type' => $attrs['booking_type'] ?? 1,
            'pickup_location' => 'Test pickup',
            'drop_location' => 'Test drop-off',
            'pickup_latitude' => $attrs['pickup_latitude'] ?? null,
            'pickup_longitude' => $attrs['pickup_longitude'] ?? null,
            'estimate_bill' => 150,
            'additional_notes' => 'Bring tools',
            'additional_information' => json_encode(['web_request' => ['category' => 'Electrical', 'urgency' => 'Today']]),
            'later_booking_date' => $attrs['later_booking_date'] ?? null,
            'later_booking_time' => $attrs['later_booking_time'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('password')->nullable();
            $table->tinyInteger('driver_admin_status')->default(1);
            $table->tinyInteger('driver_delete')->nullable();
            $table->boolean('provider_can_receive_requests')->default(false);
            $table->decimal('provider_service_lat', 10, 7)->nullable();
            $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->decimal('provider_service_radius_km', 5, 1)->nullable();
            $table->text('provider_availability_json')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('segment_id')->nullable();
            $table->unsignedInteger('service_type_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->integer('booking_type')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->decimal('estimate_bill', 12, 2)->nullable();
            $table->text('additional_notes')->nullable();
            $table->text('additional_information')->nullable();
            $table->string('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_request_drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('driver_id');
            $table->timestamps();
        });
    }

    private function dropTables(): void
    {
        foreach (['booking_request_drivers', 'bookings', 'drivers'] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') {
                DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            } else {
                Schema::disableForeignKeyConstraints();
                Schema::dropIfExists($table);
                Schema::enableForeignKeyConstraints();
            }
        }
    }
}
