<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Web\WebEngagementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WebEngagementTest extends TestCase
{
    use DatabaseTransactions;

    private array $createdTables = [];

    private int $providerSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema('users', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->integer('user_merchant_id')->nullable();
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

        $this->createSchema('drivers', function ($table) {
            $table->id();
            $table->string('merchant_driver_id')->nullable();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('profile_image')->default('');
            $table->decimal('rating', 10, 1)->nullable();
            $table->integer('total_trips')->nullable();
            $table->integer('driver_admin_status')->default(1);
            $table->integer('driver_delete')->nullable();
            $table->decimal('provider_service_lat', 10, 7)->nullable();
            $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->string('provider_headline')->nullable();
            $table->text('provider_bio')->nullable();
            $table->string('provider_verified_badge')->nullable();
            $table->decimal('provider_reliability_score', 10, 1)->nullable();
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('bookings', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->unsignedInteger('segment_id')->default(1);
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('service_type_id')->nullable();
            $table->integer('vehicle_type_id')->nullable();
            $table->integer('price_card_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->text('booking_status_history')->nullable();
            $table->string('booking_type')->default('1');
            $table->string('pickup_latitude')->nullable();
            $table->string('pickup_longitude')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->text('map_image')->nullable();
            $table->string('estimate_distance')->nullable();
            $table->string('estimate_time')->nullable();
            $table->string('estimate_bill')->nullable();
            $table->string('booking_timestamp')->nullable();
            $table->integer('platform')->default(1);
            $table->text('additional_notes')->nullable();
            $table->longText('additional_information')->nullable();
            $table->date('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('provider_substatus')->nullable();
            $table->string('cancel_reason_code')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('auto_confirm_at')->nullable();
            $table->timestamps();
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
            $table->json('channel_status_json')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_customer_notifications', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_contact_reveals', function ($table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->string('phone_last4', 4)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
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

    public function test_direct_engagement_creates_booking_notifications_and_guards_duplicates(): void
    {
        $service = app(WebEngagementService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Jane', 'Electrician');

        $booking = $service->create($this->engagementData($provider), $user);

        $this->assertSame('direct_engage', $booking->dispatch_mode);
        $this->assertSame(ProviderJobStatus::REQUESTED, (int) $booking->booking_status);
        $this->assertEquals(-15.4167, (float) $booking->pickup_latitude);
        $this->assertEquals(28.2833, (float) $booking->pickup_longitude);

        $meta = $this->engagementMeta($booking);
        $this->assertSame('direct_engage', $meta['dispatch_mode']);
        $this->assertSame('now', $meta['preferred_time']);
        $this->assertSame($provider->id, $meta['provider_id']);

        $this->assertDatabaseHas('provider_notifications', [
            'driver_id' => $provider->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_created',
        ]);
        $this->assertDatabaseHas('web_customer_notifications', [
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_created',
        ]);

        $payload = $service->payload($booking->fresh(), true);
        $this->assertArrayNotHasKey('phone', $payload);
        $this->assertSame('Engaged — waiting for provider', $payload['status_label']);
        $this->assertSame('Jane Provider', $payload['provider']['name']);

        try {
            $service->create($this->engagementData($provider), $user);
            $this->fail('Expected duplicate open engagement validation error.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('open engagement', collect($e->errors())->flatten()->first());
        }
    }

    public function test_contact_reveal_is_logged_and_returns_phone_links(): void
    {
        $service = app(WebEngagementService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Linus', 'Plumber');

        $booking = $service->create($this->engagementData($provider), $user);
        $contact = $service->contactReveal($booking->fresh(), $user);

        $digits = preg_replace('/\D/', '', (string) $provider->phoneNumber) ?: '';

        $this->assertSame($provider->phoneNumber, $contact['phone']);
        $this->assertSame('tel:+' . $digits, $contact['tel']);
        $this->assertSame('https://wa.me/' . $digits, $contact['whatsapp']);

        $this->assertDatabaseHas('web_contact_reveals', [
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'driver_id' => $provider->id,
            'phone_last4' => substr($digits, -4),
        ]);

        $meta = $this->engagementMeta($booking->fresh());
        $this->assertNotNull($meta['contact_revealed_at'] ?? null);
    }

    public function test_provider_lifecycle_records_eta_verified_arrival_and_confirmation(): void
    {
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Chisomo', 'Electrician');

        $booking = $engagements->create($this->engagementData($provider), $user);

        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 25]);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $accepted->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_ACCEPTED, $accepted->provider_substatus);
        $this->assertSame(25, $this->engagementMeta($accepted)['eta_minutes']);

        $enRoute = $lifecycle->transition($provider, $accepted, 'on_the_way');
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $enRoute->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_EN_ROUTE, $enRoute->provider_substatus);

        $arrived = $lifecycle->transition($provider, $enRoute, 'arrived', null, [
            'lat' => -15.4168,
            'lng' => 28.2834,
        ]);
        $this->assertSame(ProviderJobStatus::ARRIVED, (int) $arrived->booking_status);
        $arrival = $this->engagementMeta($arrived)['arrival'];
        $this->assertTrue((bool) $arrival['verified']);
        $this->assertLessThanOrEqual(300, $arrival['distance_meters']);

        $started = $lifecycle->transition($provider, $arrived, 'started');
        $completed = $lifecycle->transition($provider, $started, 'completed');
        $this->assertSame(ProviderJobStatus::STARTED, (int) $completed->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION, $completed->provider_substatus);
        $this->assertNotNull($completed->auto_confirm_at);

        $confirmed = $engagements->confirm($completed->fresh(), $user);
        $this->assertSame(ProviderJobStatus::COMPLETED, (int) $confirmed->booking_status);
        $this->assertNotNull($confirmed->customer_confirmed_at);
    }

    public function test_provider_decline_notifies_customer_and_suggests_available_shortlist(): void
    {
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $user = $this->newUser();
        $provider = $this->newProvider(' declined ', 'Electrician');
        $available = $this->newProvider('Available', 'Electrician');
        $busy = $this->newProvider('Busy', 'Electrician');

        $data = $this->engagementData($provider);
        $data['shortlist'] = [$available->id, $busy->id];
        $booking = $engagements->create($data, $user);
        $engagements->create($this->engagementData($busy), $user);

        $declined = $lifecycle->transition($provider, $booking, 'decline', 'No availability');

        $this->assertSame(ProviderJobStatus::DRIVER_CANCELLED, (int) $declined->booking_status);
        $this->assertSame('provider_declined_direct_engage', $declined->cancel_reason_code);
        $this->assertDatabaseHas('web_customer_notifications', [
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_declined',
        ]);

        $payload = $engagements->payload($declined->fresh(), true);
        $this->assertCount(1, $payload['suggestions']);
        $this->assertSame((int) $available->id, (int) $payload['suggestions'][0]['id']);
    }

    private function createSchema(string $table, callable $callback): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, $callback);
        $this->createdTables[] = $table;
    }

    private function newUser(array $overrides = []): User
    {
        $data = array_merge([
            'merchant_id' => 1,
            'user_merchant_id' => 1,
            'first_name' => 'Customer',
            'last_name' => 'Demo',
            'UserPhone' => '+260971000001',
            'email' => 'customer.' . Str::random(8) . '@example.test',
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

        return User::findOrFail($this->insertFiltered('users', $data));
    }

    private function newProvider(string $firstName, string $headline): Driver
    {
        $this->providerSequence++;

        $data = [
            'merchant_driver_id' => Str::random(8),
            'merchant_id' => 1,
            'first_name' => $firstName,
            'last_name' => 'Provider',
            'email' => Str::lower(Str::slug($firstName)) . '.' . Str::random(8) . '@example.test',
            'password' => bcrypt('Password123!'),
            'phoneNumber' => '+2609710' . str_pad((string) (10000 + $this->providerSequence), 5, '0', STR_PAD_LEFT),
            'profile_image' => '',
            'rating' => 4.8,
            'total_trips' => 12,
            'driver_admin_status' => 1,
            'driver_delete' => 0,
            'provider_service_lat' => null,
            'provider_service_lng' => null,
            'provider_headline' => $headline,
            'provider_bio' => 'Trusted service provider.',
            'provider_verified_badge' => 'Verified',
            'provider_reliability_score' => 96,
            'country_area_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return Driver::findOrFail($this->insertFiltered('drivers', $data));
    }

    private function insertFiltered(string $table, array $data): int
    {
        foreach ($data as $column => $value) {
            if (!Schema::hasColumn($table, $column)) {
                unset($data[$column]);
            }
        }

        return (int) DB::table($table)->insertGetId($data);
    }

    private function engagementData(Driver $provider): array
    {
        return [
            'provider_id' => $provider->id,
            'service_type_id' => 42,
            'segment_id' => 1,
            'description' => 'Fix the kitchen socket.',
            'job_location' => 'Lusaka',
            'job_latitude' => -15.4167,
            'job_longitude' => 28.2833,
            'shortlist' => [],
        ];
    }

    private function engagementMeta(Booking $booking): array
    {
        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_engagement'] ?? []);
    }
}
