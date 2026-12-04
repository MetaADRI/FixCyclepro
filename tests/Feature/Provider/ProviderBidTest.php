<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Models\Driver;
use App\Services\Web\WebBidBookingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProviderBidTest extends TestCase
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

    public function test_provider_can_submit_and_update_a_bid(): void
    {
        $provider = $this->makeProvider();
        $booking = $this->makeBooking(['merchant_id' => $provider->merchant_id]);

        $this->actingAs($provider, 'provider')
            ->post(route('provider.requests.bids.store', $booking), [
                'amount' => 200,
                'note' => 'Can do today',
            ])
            ->assertRedirect(route('provider.requests.show', $booking))
            ->assertSessionHas('status');

        $bid = DB::table('booking_request_drivers')
            ->where('booking_id', $booking)
            ->where('driver_id', $provider->id)
            ->first();

        $this->assertNotNull($bid);
        $this->assertSame(1, (int) $bid->request_status);
        $this->assertSame(200.0, (float) $bid->bid_amount);
        $this->assertSame('ZMW', $bid->bid_currency);
        $this->assertNotNull($bid->bid_sent_at);

        $this->actingAs($provider, 'provider')
            ->post(route('provider.requests.bids.store', $booking), [
                'amount' => 175.50,
                'note' => 'Updated offer',
            ])
            ->assertRedirect(route('provider.requests.show', $booking));

        $this->assertSame(1, DB::table('booking_request_drivers')
            ->where('booking_id', $booking)
            ->where('driver_id', $provider->id)
            ->count());

        $updated = DB::table('booking_request_drivers')->where('id', $bid->id)->first();
        $this->assertSame(175.5, (float) $updated->bid_amount);
        $this->assertSame('Updated offer', $updated->bid_note);
    }

    public function test_provider_without_matching_access_cannot_bid(): void
    {
        $provider = $this->makeProvider(['provider_can_receive_requests' => 0]);
        $booking = $this->makeBooking(['merchant_id' => $provider->merchant_id]);

        $this->actingAs($provider, 'provider')
            ->post(route('provider.requests.bids.store', $booking), ['amount' => 100])
            ->assertRedirect(route('provider.requests.index'))
            ->assertSessionHasErrors('booking');

        $this->assertSame(0, DB::table('booking_request_drivers')->count());
    }

    public function test_customer_selection_accepts_chosen_bid_and_rejects_others(): void
    {
        $providerOne = $this->makeProvider();
        $providerTwo = $this->makeProvider();
        $booking = $this->makeBooking(['merchant_id' => $providerOne->merchant_id]);
        $firstBid = $this->makeBid($booking, $providerOne->id, 200);
        $secondBid = $this->makeBid($booking, $providerTwo->id, 180);

        $service = app(WebBidBookingService::class);
        $service->chooseBid(Booking::find($booking), BookingRequestDriver::find($firstBid));

        $accepted = Booking::find($booking);
        $this->assertSame($providerOne->id, (int) $accepted->driver_id);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $accepted->booking_status);
        $this->assertSame(200.0, (float) $accepted->estimate_bill);
        $this->assertSame(2, (int) BookingRequestDriver::find($firstBid)->request_status);
        $this->assertSame(3, (int) BookingRequestDriver::find($secondBid)->request_status);
    }

    public function test_customer_selection_rejects_overlapping_provider_job(): void
    {
        $provider = $this->makeProvider();
        $existing = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'booking_status' => ProviderJobStatus::ACCEPTED,
            'driver_id' => $provider->id,
            'later_booking_date' => '2026-12-10',
            'later_booking_time' => '10:00',
        ]);
        $booking = $this->makeBooking([
            'merchant_id' => $provider->merchant_id,
            'later_booking_date' => '2026-12-10',
            'later_booking_time' => '10:30',
        ]);
        $bid = $this->makeBid($booking, $provider->id, 300);

        try {
            app(WebBidBookingService::class)->chooseBid(Booking::find($booking), BookingRequestDriver::find($bid));
            $this->fail('Expected overlap validation exception.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bid', $e->errors());
        }

        $this->assertNull(Booking::find($booking)->driver_id);
        $this->assertSame(ProviderJobStatus::REQUESTED, (int) Booking::find($booking)->booking_status);
        $this->assertNotNull(Booking::find($existing));
    }

    private function makeProvider(array $attrs = []): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = 1;
        $driver->merchant_driver_id = 1;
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
        $driver->save();

        return $driver;
    }

    private function makeBooking(array $attrs = []): int
    {
        return (int) DB::table('bookings')->insertGetId([
            'merchant_id' => $attrs['merchant_id'] ?? 1,
            'driver_id' => $attrs['driver_id'] ?? null,
            'booking_status' => $attrs['booking_status'] ?? ProviderJobStatus::REQUESTED,
            'booking_type' => $attrs['booking_type'] ?? 2,
            'dispatch_mode' => $attrs['dispatch_mode'] ?? 'web_bid',
            'segment_id' => $attrs['segment_id'] ?? null,
            'service_type_id' => $attrs['service_type_id'] ?? null,
            'country_area_id' => $attrs['country_area_id'] ?? null,
            'pickup_location' => 'Test pickup',
            'drop_location' => 'Test drop-off',
            'pickup_latitude' => $attrs['pickup_latitude'] ?? -15.410,
            'pickup_longitude' => $attrs['pickup_longitude'] ?? 28.310,
            'estimate_bill' => $attrs['estimate_bill'] ?? 100,
            'travel_time' => $attrs['travel_time'] ?? null,
            'booking_timestamp' => $attrs['booking_timestamp'] ?? null,
            'later_booking_date' => $attrs['later_booking_date'] ?? null,
            'later_booking_time' => $attrs['later_booking_time'] ?? null,
            'additional_information' => json_encode(['web_request' => ['category' => 'Electrical']]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeBid(int $bookingId, int $driverId, float $amount): int
    {
        return (int) DB::table('booking_request_drivers')->insertGetId([
            'booking_id' => $bookingId,
            'driver_id' => $driverId,
            'request_status' => 1,
            'bid_amount' => $amount,
            'bid_currency' => 'ZMW',
            'bid_note' => 'Offer',
            'bid_sent_at' => now(),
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
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->integer('booking_type')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->unsignedInteger('segment_id')->nullable();
            $table->unsignedInteger('service_type_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->decimal('estimate_bill', 12, 2)->nullable();
            $table->integer('travel_time')->nullable();
            $table->timestamp('booking_timestamp')->nullable();
            $table->string('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->text('additional_notes')->nullable();
            $table->text('additional_information')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_request_drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('driver_id');
            $table->tinyInteger('request_status')->default(1);
            $table->decimal('bid_amount', 12, 2)->nullable();
            $table->string('bid_currency', 10)->nullable();
            $table->text('bid_note')->nullable();
            $table->timestamp('bid_sent_at')->nullable();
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
