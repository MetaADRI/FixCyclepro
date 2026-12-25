<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Models\Driver;
use App\Models\User;
use App\Services\Web\WebBidBookingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderWebRequestMatchingAcceptanceTest extends TestCase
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

    public function test_one_customer_three_requests_three_specialist_providers_see_relevant_work_and_accept(): void
    {
        $customer = $this->makeCustomer(101);

        $plumber = $this->makeProvider('Plumber', 1, 11);
        $electrician = $this->makeProvider('Electrician', 2, 12);
        $cleaner = $this->makeProvider('Cleaner', 3, 13);

        $plumbingRequest = $this->makeRequest($customer, [
            'segment_id' => 1,
            'service_type_id' => 11,
            'category' => 'Plumbing',
            'description' => 'Leaking kitchen pipe in Kabulonga',
            'pickup_latitude' => -15.405,
            'pickup_longitude' => 28.305,
            'budget' => 250,
        ]);
        $electricalRequest = $this->makeRequest($customer, [
            'segment_id' => 2,
            'service_type_id' => 12,
            'category' => 'Electrical',
            'description' => 'Faulty DB board in Woodlands',
            'pickup_latitude' => -15.420,
            'pickup_longitude' => 28.320,
            'budget' => 400,
        ]);
        $cleaningRequest = $this->makeRequest($customer, [
            'segment_id' => 3,
            'service_type_id' => 13,
            'category' => 'Cleaning',
            'description' => 'Deep clean in Roma',
            'pickup_latitude' => -15.410,
            'pickup_longitude' => 28.285,
            'budget' => 180,
        ]);

        $this->assertFeedMatches($plumber, [$plumbingRequest->id], [$electricalRequest->id, $cleaningRequest->id]);
        $this->assertFeedMatches($electrician, [$electricalRequest->id], [$plumbingRequest->id, $cleaningRequest->id]);
        $this->assertFeedMatches($cleaner, [$cleaningRequest->id], [$plumbingRequest->id, $electricalRequest->id]);

        $this->acceptForProvider($plumber, $plumbingRequest, 260);
        $this->acceptForProvider($electrician, $electricalRequest, 390);
        $this->acceptForProvider($cleaner, $cleaningRequest, 175);

        foreach ([$plumbingRequest, $electricalRequest, $cleaningRequest] as $request) {
            $this->assertSame(ProviderJobStatus::ACCEPTED, (int) Booking::find($request->id)->booking_status);
        }
    }

    public function test_two_customers_two_requests_three_providers_see_and_accept_relevant_work(): void
    {
        $customerOne = $this->makeCustomer(201);
        $customerTwo = $this->makeCustomer(202);

        $plumber = $this->makeProvider('Plumber', 1, 11);
        $electrician = $this->makeProvider('Electrician', 2, 12);
        $cleaner = $this->makeProvider('Cleaner', 3, 13);

        $electricalRequest = $this->makeRequest($customerOne, [
            'segment_id' => 2,
            'service_type_id' => 12,
            'category' => 'Electrical',
            'description' => 'Replace broken socket in Northmead',
            'pickup_latitude' => -15.395,
            'pickup_longitude' => 28.315,
            'budget' => 300,
        ]);
        $cleaningRequest = $this->makeRequest($customerTwo, [
            'segment_id' => 3,
            'service_type_id' => 13,
            'category' => 'Cleaning',
            'description' => 'Office cleaning in CBD',
            'pickup_latitude' => -15.415,
            'pickup_longitude' => 28.290,
            'budget' => 220,
        ]);

        $this->assertFeedMatches($plumber, [], [$electricalRequest->id, $cleaningRequest->id]);
        $this->assertFeedMatches($electrician, [$electricalRequest->id], [$cleaningRequest->id]);
        $this->assertFeedMatches($cleaner, [$cleaningRequest->id], [$electricalRequest->id]);

        $this->acceptForProvider($electrician, $electricalRequest, 290);
        $this->acceptForProvider($cleaner, $cleaningRequest, 210);

        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) Booking::find($electricalRequest->id)->booking_status);
        $this->assertSame($electrician->id, (int) Booking::find($electricalRequest->id)->driver_id);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) Booking::find($cleaningRequest->id)->booking_status);
        $this->assertSame($cleaner->id, (int) Booking::find($cleaningRequest->id)->driver_id);

        $this->actingAs($plumber, 'provider')
            ->getJson(route('provider.requests.feed'))
            ->assertOk()
            ->assertJsonCount(0, 'requests');
    }

    private function assertFeedMatches(Driver $provider, array $expectedIds, array $excludedIds): void
    {
        $response = $this->actingAs($provider, 'provider')
            ->getJson(route('provider.requests.feed'))
            ->assertOk();

        $feedIds = collect($response->json('requests'))->pluck('id')->map(fn($id) => (int) $id)->all();

        foreach ($expectedIds as $id) {
            $this->assertContains((int) $id, $feedIds, "Provider {$provider->first_name} should see request {$id}");
            $this->actingAs($provider, 'provider')
                ->get(route('provider.requests.show', $id))
                ->assertOk();
        }
        foreach ($excludedIds as $id) {
            $this->assertNotContains((int) $id, $feedIds, "Provider {$provider->first_name} should not see unrelated request {$id}");
            $this->actingAs($provider, 'provider')
                ->get(route('provider.requests.show', $id))
                ->assertNotFound();
        }
    }

    private function acceptForProvider(Driver $provider, Booking $booking, float $amount): void
    {
        $this->actingAs($provider, 'provider')
            ->post(route('provider.requests.bids.store', $booking->id), [
                'amount' => $amount,
                'note' => 'I have the right tools and experience.',
            ])
            ->assertRedirect(route('provider.requests.show', $booking->id))
            ->assertSessionHas('status');

        $bid = BookingRequestDriver::where('booking_id', $booking->id)
            ->where('driver_id', $provider->id)
            ->firstOrFail();
        $this->assertSame(1, (int) $bid->request_status);

        $accepted = app(WebBidBookingService::class)->chooseBid($booking->fresh(), $bid->fresh());

        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $accepted->booking_status);
        $this->assertSame($provider->id, (int) $accepted->driver_id);
        $this->assertSame(2, (int) $bid->fresh()->request_status);
    }

    private function makeCustomer(int $suffix): User
    {
        $customer = new User();
        $customer->merchant_id = 1;
        $customer->country_area_id = 1;
        $customer->name = 'Customer ' . $suffix;
        $customer->Email = 'customer' . $suffix . '@fixcycle.test';
        $customer->UserPhone = '+2609771' . str_pad((string) $suffix, 5, '0', STR_PAD_LEFT);
        $customer->password = Hash::make('Password123!');
        $customer->save();

        return $customer;
    }

    private function makeProvider(string $name, int $segmentId, int $serviceTypeId): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = 1;
        $driver->first_name = $name;
        $driver->email = strtolower($name) . '.' . uniqid() . '@fixcycle.test';
        $driver->phoneNumber = '+260975' . random_int(100000, 999999);
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->driver_delete = null;
        $driver->country_area_id = 1;
        $driver->provider_can_receive_requests = 1;
        $driver->provider_service_lat = -15.410;
        $driver->provider_service_lng = 28.300;
        $driver->provider_service_radius_km = 20;
        $driver->save();

        DB::table('driver_segment')->insert([
            'driver_id' => $driver->id,
            'segment_id' => $segmentId,
        ]);
        DB::table('driver_service_type')->insert([
            'driver_id' => $driver->id,
            'service_type_id' => $serviceTypeId,
        ]);
        DB::table('provider_service_offerings')->insert([
            'driver_id' => $driver->id,
            'segment_id' => $segmentId,
            'service_type_id' => $serviceTypeId,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $driver;
    }

    private function makeRequest(User $customer, array $data): Booking
    {
        return app(WebBidBookingService::class)->create([
            'segment_id' => $data['segment_id'],
            'service_type_id' => $data['service_type_id'],
            'category' => $data['category'],
            'description' => $data['description'],
            'pickup_location' => 'Lusaka',
            'pickup_latitude' => $data['pickup_latitude'],
            'pickup_longitude' => $data['pickup_longitude'],
            'urgency' => 'Today',
            'budget' => $data['budget'],
        ], $customer);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('user_merchant_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('name')->nullable();
            $table->string('Email')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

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

        Schema::create('driver_segment', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id');
            $table->unsignedInteger('segment_id');
        });

        Schema::create('driver_service_type', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id');
            $table->unsignedInteger('service_type_id');
        });

        Schema::create('provider_service_offerings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id');
            $table->unsignedInteger('segment_id')->nullable();
            $table->unsignedInteger('service_type_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('segment_id')->nullable();
            $table->unsignedInteger('service_type_id')->nullable();
            $table->unsignedInteger('vehicle_type_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->integer('booking_type')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->decimal('drop_latitude', 10, 7)->nullable();
            $table->decimal('drop_longitude', 10, 7)->nullable();
            $table->decimal('estimate_bill', 12, 2)->nullable();
            $table->integer('travel_time')->nullable();
            $table->integer('estimate_time')->nullable();
            $table->timestamp('booking_timestamp')->nullable();
            $table->string('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->text('additional_notes')->nullable();
            $table->text('additional_information')->nullable();
            $table->integer('platform')->nullable();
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

        Schema::create('provider_job_status_histories', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->integer('from_status')->nullable();
            $table->integer('to_status')->nullable();
            $table->string('actor_type')->nullable();
            $table->unsignedInteger('actor_id')->nullable();
            $table->text('note')->nullable();
            $table->text('meta_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    private function dropTables(): void
    {
        foreach ([
            'provider_job_status_histories',
            'booking_request_drivers',
            'bookings',
            'provider_service_offerings',
            'driver_service_type',
            'driver_segment',
            'drivers',
            'users',
        ] as $table) {
            Schema::disableForeignKeyConstraints();
            Schema::dropIfExists($table);
            Schema::enableForeignKeyConstraints();
        }
    }
}
