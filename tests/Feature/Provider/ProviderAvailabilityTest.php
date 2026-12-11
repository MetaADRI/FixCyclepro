<?php

namespace Tests\Feature\Provider;

use App\Models\Driver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderAvailabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        Schema::create('users', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('email')->nullable(); $table->string('password')->nullable(); $table->rememberToken(); $table->timestamps(); });
        Schema::create('merchants', function (Blueprint $table) { $table->increments('id'); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('password')->nullable();
            $table->tinyInteger('driver_admin_status')->default(1);
            $table->tinyInteger('driver_delete')->nullable();
            $table->string('provider_onboarding_status',40)->nullable()->default('approved');
            $table->unsignedTinyInteger('provider_profile_completeness')->default(100);
            $table->boolean('provider_can_receive_requests')->default(true);
            $table->decimal('provider_service_radius_km',6,2)->nullable();
            $table->decimal('provider_service_lat',10,7)->nullable();
            $table->decimal('provider_service_lng',10,7)->nullable();
            $table->timestamp('provider_location_updated_at')->nullable();
            $table->json('provider_availability_json')->nullable();
            $table->text('provider_bio')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('profile_image')->nullable();
            $table->boolean('is_active_now')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('active_since_at')->nullable();
            $table->boolean('share_live_location')->default(false);
            $table->decimal('live_lat',10,7)->nullable();
            $table->decimal('live_lng',10,7)->nullable();
            $table->string('location_source',20)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    protected function tearDown(): void { $this->dropTables(); parent::tearDown(); }
    private function dropTables(): void
    {
        foreach (['drivers','merchants','users'] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            else Schema::dropIfExists($table);
        }
    }

    private function makeDriver(): Driver
    {
        $merchantId = DB::table('merchants')->insertGetId(['name' => 'M', 'created_at'=>now(),'updated_at'=>now()]);
        $driver = new Driver();
        $driver->merchant_id = $merchantId;
        $driver->first_name = 'Prov';
        $driver->email = 'prov@example.com';
        $driver->phoneNumber = '+260971111111';
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->provider_onboarding_status = 'approved';
        $driver->provider_profile_completeness = 100;
        $driver->provider_can_receive_requests = true;
        $driver->provider_service_lat = -15.4167;
        $driver->provider_service_lng = 28.2833;
        $driver->save();
        return $driver;
    }

    public function test_provider_can_toggle_active_and_offline(): void
    {
        $driver = $this->makeDriver();
        $this->actingAs($driver, 'provider')
            ->post(route('provider.availability.toggle'), ['is_active_now' => 1, 'share_live_location' => 0])
            ->assertRedirect();
        $driver->refresh();
        $this->assertTrue((bool)$driver->is_active_now);
        $this->assertNotNull($driver->last_seen_at);

        $this->actingAs($driver, 'provider')
            ->post(route('provider.availability.toggle'), ['is_active_now' => 0])
            ->assertRedirect();
        $driver->refresh();
        $this->assertFalse((bool)$driver->is_active_now);
        $this->assertNull($driver->active_since_at);
    }

    public function test_heartbeat_updates_last_seen_and_live_location_when_shared(): void
    {
        $driver = $this->makeDriver();
        $driver->is_active_now = true;
        $driver->share_live_location = true;
        $driver->active_since_at = now()->subMinutes(5);
        $driver->last_seen_at = now()->subMinutes(5);
        $driver->save();

        $this->actingAs($driver, 'provider')
            ->postJson(route('provider.availability.heartbeat'), ['lat' => -15.4000, 'lng' => 28.3000])
            ->assertOk()
            ->assertJson(['ok' => true, 'is_active_now' => true]);

        $driver->refresh();
        $this->assertEquals(-15.4000, (float)$driver->live_lat);
        $this->assertEquals(28.3000, (float)$driver->live_lng);
        $this->assertEquals('live', $driver->location_source);
        $this->assertTrue(\Carbon\Carbon::parse($driver->last_seen_at)->gt(now()->subMinute()));
    }

    public function test_stale_provider_is_auto_marked_offline(): void
    {
        config(['web.provider_heartbeat_timeout_minutes' => 10, 'web.provider_auto_off_hours' => 8]);
        $driver = $this->makeDriver();
        $driver->is_active_now = true;
        $driver->active_since_at = now()->subMinutes(30);
        $driver->last_seen_at = now()->subMinutes(30);
        $driver->save();

        $service = app(\App\Services\Provider\ProviderPresenceService::class);
        $service->expireIfStale($driver);
        $driver->refresh();

        $this->assertFalse((bool)$driver->is_active_now);
        $this->assertFalse((bool)$driver->share_live_location);
    }
}
