<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Services\Provider\ProviderJobLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProviderJobLifecycleTest extends TestCase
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

    public function test_provider_can_progress_job_and_customer_confirms_completion(): void
    {
        $provider = $this->makeProvider();
        $booking = $this->makeBooking($provider, ['booking_status' => ProviderJobStatus::ACCEPTED]);
        $service = app(ProviderJobLifecycleService::class);

        $service->transition($provider, Booking::find($booking), 'arrived');
        $service->transition($provider, Booking::find($booking), 'started');
        $completed = $service->transition($provider, Booking::find($booking), 'completed', 'All done');

        $this->assertSame(ProviderJobStatus::STARTED, (int) $completed->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION, $completed->provider_substatus);
        $this->assertNotNull($completed->auto_confirm_at);

        $history = json_decode($completed->booking_status_history, true);
        $last = end($history);
        $this->assertSame(ProviderJobStatus::STARTED, $last['booking_status']);
        $this->assertArrayHasKey('booking_timestamp', $last);

        $confirmed = $service->confirmCompletion($completed, 78);
        $this->assertSame(ProviderJobStatus::COMPLETED, (int) $confirmed->booking_status);
        $this->assertNotNull($confirmed->customer_confirmed_at);
        $this->assertNull($confirmed->provider_substatus);
        $this->assertNull($confirmed->auto_confirm_at);
    }

    public function test_customer_cannot_confirm_before_provider_marks_complete(): void
    {
        $provider = $this->makeProvider();
        $booking = $this->makeBooking($provider, ['booking_status' => ProviderJobStatus::ACCEPTED]);
        $service = app(ProviderJobLifecycleService::class);

        $this->expectException(ValidationException::class);
        $service->confirmCompletion(Booking::find($booking), 78);
    }

    public function test_auto_confirm_processes_due_jobs_and_skips_open_disputes(): void
    {
        $provider = $this->makeProvider();
        $due = $this->makeBooking($provider, [
            'booking_status' => ProviderJobStatus::STARTED,
            'provider_substatus' => ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION,
            'auto_confirm_at' => now()->subMinute(),
        ]);
        $disputed = $this->makeBooking($provider, [
            'booking_status' => ProviderJobStatus::STARTED,
            'provider_substatus' => ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION,
            'auto_confirm_at' => now()->subMinute(),
            'dispute_status' => 'open',
        ]);

        $count = app(ProviderJobLifecycleService::class)->autoConfirmDue();

        $this->assertSame(1, $count);
        $this->assertSame(ProviderJobStatus::COMPLETED, (int) Booking::find($due)->booking_status);
        $this->assertSame(ProviderJobStatus::STARTED, (int) Booking::find($disputed)->booking_status);
    }

    public function test_provider_jobs_page_renders_for_authenticated_provider(): void
    {
        $provider = $this->makeProvider();
        $this->makeBooking($provider, ['booking_status' => ProviderJobStatus::ACCEPTED]);

        $this->actingAs($provider, 'provider')
            ->get(route('provider.jobs.index'))
            ->assertOk()
            ->assertSee('Test pickup')
            ->assertSee('Accepted');
    }

    public function test_provider_cancel_only_touches_own_web_jobs(): void
    {
        $provider = $this->makeProvider();
        $other = $this->makeProvider();
        $job = $this->makeBooking($provider, ['booking_status' => ProviderJobStatus::ACCEPTED]);
        $otherJob = $this->makeBooking($other, ['booking_status' => ProviderJobStatus::ACCEPTED]);

        $service = app(ProviderJobLifecycleService::class);
        $service->cancel($provider, Booking::find($job), 'Parts unavailable');

        $this->assertSame(ProviderJobStatus::DRIVER_CANCELLED, (int) Booking::find($job)->booking_status);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) Booking::find($otherJob)->booking_status);

        $this->expectException(ValidationException::class);
        $service->cancel($provider, Booking::find($otherJob));
    }

    private function makeProvider(): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = 1;
        $driver->merchant_driver_id = (int) Driver::max('id') + 1;
        $driver->first_name = 'Prov';
        $driver->email = 'provider.' . uniqid() . '@example.com';
        $driver->phoneNumber = '+260970000001';
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->driver_delete = null;
        $driver->provider_can_receive_requests = 1;
        $driver->save();

        return $driver;
    }

    private function makeBooking(Driver $provider, array $attrs = []): int
    {
        return (int) DB::table('bookings')->insertGetId([
            'merchant_id' => $provider->merchant_id,
            'merchant_booking_id' => (int) DB::table('bookings')->max('merchant_booking_id') + 1,
            'user_id' => $attrs['user_id'] ?? 78,
            'driver_id' => $attrs['driver_id'] ?? $provider->id,
            'booking_status' => $attrs['booking_status'] ?? ProviderJobStatus::REQUESTED,
            'booking_status_history' => json_encode([]),
            'booking_type' => 2,
            'dispatch_mode' => $attrs['dispatch_mode'] ?? 'web_bid',
            'pickup_location' => 'Test pickup',
            'drop_location' => 'Test drop-off',
            'estimate_bill' => 250,
            'additional_notes' => 'Test job',
            'additional_information' => json_encode(['web_request' => ['category' => 'Electrical']]),
            'later_booking_date' => '2026-12-10',
            'later_booking_time' => '10:00',
            'provider_substatus' => $attrs['provider_substatus'] ?? null,
            'auto_confirm_at' => $attrs['auto_confirm_at'] ?? null,
            'customer_confirmed_at' => $attrs['customer_confirmed_at'] ?? null,
            'dispute_status' => $attrs['dispute_status'] ?? null,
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
            $table->string('first_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('password')->nullable();
            $table->tinyInteger('driver_admin_status')->default(1);
            $table->tinyInteger('driver_delete')->nullable();
            $table->boolean('provider_can_receive_requests')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->text('booking_status_history')->nullable();
            $table->integer('booking_type')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->decimal('estimate_bill', 12, 2)->nullable();
            $table->text('additional_notes')->nullable();
            $table->text('additional_information')->nullable();
            $table->string('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->string('provider_substatus')->nullable();
            $table->timestamp('auto_confirm_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->string('cancel_reason_code')->nullable();
            $table->string('dispute_status')->nullable();
            $table->timestamps();
        });

        Schema::create('provider_reliability_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('driver_id')->index();
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('event_type', 40)->index();
            $table->unsignedTinyInteger('severity')->default(0);
            $table->unsignedInteger('minutes_value')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'event_type']);
        });

        Schema::create('provider_job_status_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('from_status')->nullable();
            $table->unsignedInteger('to_status');
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('note')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    private function dropTables(): void
    {
        foreach (['provider_reliability_events', 'provider_job_status_histories', 'bookings', 'drivers'] as $table) {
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
