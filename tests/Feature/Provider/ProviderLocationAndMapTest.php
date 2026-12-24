<?php

namespace Tests\Feature\Provider;

use App\Models\Driver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderLocationAndMapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        Schema::create('users', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('email')->nullable(); $table->string('password')->nullable(); $table->rememberToken(); $table->timestamps(); });
        Schema::create('merchants', function (Blueprint $table) { $table->increments('id'); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('segment_groups', function (Blueprint $table) { $table->increments('id'); $table->string('group_name'); $table->tinyInteger('status')->default(1); $table->timestamps(); });
        Schema::create('segments', function (Blueprint $table) { $table->increments('id'); $table->string('slag', 50)->nullable(); $table->tinyInteger('sub_group_for_app')->nullable(); $table->tinyInteger('sub_group_for_admin')->nullable(); $table->unsignedInteger('segment_group_id'); $table->tinyInteger('is_coming_soon')->nullable(); $table->string('icon')->nullable(); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('segment_translations', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('segment_id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('locale', 10)->nullable(); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('service_types', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->unsignedInteger('segment_id')->nullable(); $table->string('serviceName')->nullable(); $table->tinyInteger('serviceStatus')->default(1); $table->timestamps(); });
        Schema::create('service_translations', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('service_type_id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('locale', 10)->nullable(); $table->string('serviceName')->nullable(); $table->timestamps(); });
        Schema::create('merchant_segment', function (Blueprint $table) { $table->unsignedInteger('merchant_id'); $table->unsignedInteger('segment_id'); $table->string('segment_icon')->nullable(); });
        Schema::create('merchant_service_type', function (Blueprint $table) { $table->unsignedInteger('merchant_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id'); $table->string('service_icon')->nullable(); $table->tinyInteger('is_recommended')->nullable(); $table->tinyInteger('sequence')->nullable(); });
        Schema::create('service_areas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name'); $table->string('slug')->nullable(); $table->string('city')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable(); $table->decimal('center_lng', 10, 7)->nullable();
            $table->decimal('min_lat', 10, 7)->nullable(); $table->decimal('max_lat', 10, 7)->nullable();
            $table->decimal('min_lng', 10, 7)->nullable(); $table->decimal('max_lng', 10, 7)->nullable();
            $table->decimal('default_radius_km', 6, 2)->nullable(); $table->decimal('max_radius_km', 6, 2)->nullable();
            $table->boolean('is_enabled')->default(true); $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('service_area_neighbourhoods', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('service_area_id'); $table->string('name');
            $table->decimal('lat', 10, 7)->nullable(); $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('is_enabled')->default(true); $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->string('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable(); $table->string('last_name')->nullable();
            $table->string('email')->nullable(); $table->string('phoneNumber')->nullable(); $table->string('password')->nullable();
            $table->decimal('rating', 10, 1)->nullable(); $table->integer('total_trips')->nullable();
            $table->integer('driver_admin_status')->default(1); $table->integer('driver_delete')->default(0);
            $table->decimal('provider_service_lat', 10, 7)->nullable(); $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->decimal('provider_service_radius_km', 10, 2)->nullable();
            $table->timestamp('provider_location_updated_at')->nullable();
            $table->string('provider_headline')->nullable(); $table->text('provider_bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable(); $table->text('provider_skills')->nullable();
            $table->text('languages_known')->nullable(); $table->text('provider_credentials_notes')->nullable();
            $table->string('provider_verified_badge')->nullable(); $table->decimal('provider_reliability_score', 10, 1)->nullable();
            $table->unsignedTinyInteger('provider_profile_completeness')->default(100);
            $table->string('provider_onboarding_status')->nullable(); $table->boolean('provider_can_receive_requests')->default(false);
            $table->boolean('is_active_now')->default(false); $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('active_since_at')->nullable(); $table->boolean('share_live_location')->default(false);
            $table->decimal('wallet_money', 10, 2)->default(0);
            $table->unsignedInteger('country_area_id')->nullable(); $table->string('profile_image')->nullable();
            $table->json('provider_availability_json')->nullable();
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('driver_segment', function (Blueprint $table) { $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id'); });
        Schema::create('driver_service_type', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id'); $table->timestamps(); });
        Schema::create('provider_onboarding_drafts', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->string('current_step', 60)->default('basic_profile'); $table->json('payload_json')->nullable(); $table->unsignedTinyInteger('completeness_percent')->default(0); $table->timestamp('submitted_at')->nullable(); $table->timestamp('last_saved_at')->nullable(); $table->timestamps(); $table->unique('driver_id'); });
        Schema::create('provider_service_offerings', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id')->nullable(); $table->string('custom_service_name')->nullable(); $table->text('description')->nullable(); $table->string('pricing_mode', 30)->default('quote'); $table->decimal('price_amount', 12, 2)->nullable(); $table->string('currency', 10)->default('ZMW'); $table->boolean('is_active')->default(true); $table->boolean('is_custom')->default(false); $table->string('approval_status', 30)->default('approved'); $table->timestamps(); });
        Schema::create('provider_custom_service_requests', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->string('requested_name'); $table->text('description')->nullable(); $table->string('status', 30)->default('pending'); $table->unsignedInteger('approved_service_type_id')->nullable(); $table->unsignedInteger('reviewed_by')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->text('admin_notes')->nullable(); $table->timestamps(); });
        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('merchant_id')->default(1); $table->unsignedInteger('segment_id')->default(1);
            $table->unsignedInteger('user_id')->default(1); $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('merchant_booking_id')->nullable(); $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('service_type_id')->nullable(); $table->integer('booking_status')->default(1000);
            $table->string('booking_type')->default('1'); $table->string('pickup_latitude')->nullable(); $table->string('pickup_longitude')->nullable();
            $table->string('pickup_location')->nullable(); $table->string('estimate_bill')->nullable(); $table->text('additional_notes')->nullable();
            $table->longText('additional_information')->nullable(); $table->date('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable(); $table->string('dispatch_mode')->nullable(); $table->string('provider_substatus')->nullable();
            $table->text('booking_status_history')->nullable(); $table->timestamps();
        });
        Schema::create('provider_notifications', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedBigInteger('booking_id')->nullable(); $table->string('type', 80); $table->string('title'); $table->text('body'); $table->json('data_json')->nullable(); $table->timestamp('read_at')->nullable(); $table->timestamps(); });
        Schema::create('provider_reviews', function (Blueprint $table) { $table->increments('id'); $table->unsignedBigInteger('user_id'); $table->unsignedInteger('driver_id'); $table->unsignedBigInteger('booking_id')->nullable(); $table->text('review')->nullable(); $table->unsignedTinyInteger('rating'); $table->boolean('is_visible')->default(true); $table->json('rating_tags')->nullable(); $table->string('source', 30)->default('customer'); $table->text('provider_reply')->nullable(); $table->timestamp('provider_replied_at')->nullable(); $table->timestamps(); });
        Schema::create('provider_credibility_scores', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id')->unique(); $table->decimal('average_rating', 10, 2)->nullable(); $table->decimal('bayesian_rating', 10, 2)->nullable(); $table->unsignedInteger('ratings_count')->default(0); $table->unsignedInteger('completed_jobs_count')->default(0); $table->string('badge', 40)->nullable(); $table->decimal('completion_rate', 5, 2)->nullable(); $table->unsignedInteger('response_rate')->nullable(); $table->json('meta_json')->nullable(); $table->timestamps(); });
        Schema::create('provider_no_show_reports', function (Blueprint $table) { $table->increments('id'); $table->unsignedBigInteger('booking_id')->unique(); $table->unsignedBigInteger('user_id'); $table->unsignedInteger('driver_id'); $table->text('reason')->nullable(); $table->string('status', 30)->default('pending'); $table->text('provider_response')->nullable(); $table->timestamp('response_due_at')->nullable(); $table->timestamps(); });
        Schema::create('provider_penalties', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedBigInteger('booking_id')->nullable(); $table->string('type', 40); $table->unsignedTinyInteger('stars')->nullable(); $table->text('reason')->nullable(); $table->string('status', 30)->default('active'); $table->timestamps(); });
    }

    protected function tearDown(): void { $this->dropTables(); parent::tearDown(); }

    private function dropTables(): void
    {
        foreach ([
            'provider_penalties', 'provider_no_show_reports', 'provider_credibility_scores', 'provider_reviews', 'provider_notifications',
            'bookings', 'provider_custom_service_requests', 'provider_service_offerings', 'provider_onboarding_drafts',
            'driver_service_type', 'driver_segment', 'drivers', 'service_area_neighbourhoods', 'service_areas',
            'merchant_service_type', 'merchant_segment', 'service_translations', 'service_types', 'segment_translations',
            'segments', 'segment_groups', 'merchants', 'users',
        ] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            else Schema::dropIfExists($table);
        }
    }

    private function seedBase(): Driver
    {
        $merchantId = DB::table('merchants')->insertGetId(['name' => 'M', 'created_at' => now(), 'updated_at' => now()]);
        $groupId = DB::table('segment_groups')->insertGetId(['group_name' => 'HANDYMAN', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $segmentId = DB::table('segments')->insertGetId(['slag' => 'PLUMBER', 'segment_group_id' => $groupId, 'sub_group_for_app' => 2, 'sub_group_for_admin' => 2, 'is_coming_soon' => 0, 'name' => 'Plumber', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('segment_translations')->insert(['segment_id' => $segmentId, 'merchant_id' => $merchantId, 'locale' => 'en', 'name' => 'Plumber', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('merchant_segment')->insert(['merchant_id' => $merchantId, 'segment_id' => $segmentId, 'segment_icon' => null]);
        $serviceTypeId = DB::table('service_types')->insertGetId(['merchant_id' => $merchantId, 'segment_id' => $segmentId, 'serviceName' => 'Pipe Fix', 'serviceStatus' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('service_translations')->insert(['service_type_id' => $serviceTypeId, 'merchant_id' => $merchantId, 'locale' => 'en', 'serviceName' => 'Pipe Fix', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('merchant_service_type')->insert(['merchant_id' => $merchantId, 'segment_id' => $segmentId, 'service_type_id' => $serviceTypeId]);
        $areaId = DB::table('service_areas')->insertGetId([
            'name' => 'Lusaka', 'slug' => 'lusaka', 'city' => 'Lusaka',
            'center_lat' => -15.4167, 'center_lng' => 28.2833,
            'min_lat' => -15.65, 'max_lat' => -15.20, 'min_lng' => 28.05, 'max_lng' => 28.55,
            'default_radius_km' => 10, 'max_radius_km' => 30, 'is_enabled' => 1, 'sort_order' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('service_area_neighbourhoods')->insert([
            'service_area_id' => $areaId, 'name' => 'Cairo Road', 'lat' => -15.4200, 'lng' => 28.2900,
            'is_enabled' => 1, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $driver = new Driver();
        $driver->merchant_id = $merchantId;
        $driver->first_name = 'Prov'; $driver->last_name = 'One';
        $driver->email = 'prov@example.com'; $driver->phoneNumber = '+260971111111';
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->provider_onboarding_status = 'approved';
        $driver->provider_profile_completeness = 100;
        $driver->provider_can_receive_requests = true;
        $driver->provider_service_lat = -15.4167; $driver->provider_service_lng = 28.2833;
        $driver->provider_service_radius_km = 10;
        $driver->provider_headline = 'Experienced plumber';
        $driver->years_experience = 8;
        $driver->provider_skills = 'Pipe fitting, Leak repair, Geyser installation';
        $driver->languages_known = 'English, Bemba';
        $driver->provider_credentials_notes = 'Certified plumbing technician';
        $driver->save();
        DB::table('driver_segment')->insert(['driver_id' => $driver->id, 'segment_id' => $segmentId]);
        DB::table('driver_service_type')->insert(['driver_id' => $driver->id, 'segment_id' => $segmentId, 'service_type_id' => $serviceTypeId, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('provider_service_offerings')->insert(['driver_id' => $driver->id, 'segment_id' => $segmentId, 'service_type_id' => $serviceTypeId, 'pricing_mode' => 'per_job', 'price_amount' => 150, 'currency' => 'ZMW', 'is_active' => 1, 'is_custom' => 0, 'approval_status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
        return $driver;
    }

    public function test_local_leaflet_and_lusaka_bounds_render_on_discover_onboarding_and_dashboard(): void
    {
        $driver = $this->seedBase();
        $this->get(route('web.discover'))
            ->assertOk()
            ->assertSee('js/leaflet/leaflet.js', false)
            ->assertSee('window.FixMap.whenReady', false)
            ->assertSee('maxBounds', false)
            ->assertSee('[[-15.65,28.05],[-15.2,28.55]]', false);

        $this->actingAs($driver, 'provider')->get(route('provider.onboarding.index', ['step' => 'location']))
            ->assertOk()
            ->assertSee('provider-use-gps', false)
            ->assertSee('provider-manual-pin', false)
            ->assertSee('FixMap.create', false)
            ->assertSee('navigator.geolocation', false)
            ->assertDontSee('unpkg.com/leaflet', false);

        $this->actingAs($driver, 'provider')->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('provider-dashboard-map', false)
            ->assertSee('provider-refresh-gps', false)
            ->assertSee('provider-gps-lat', false)
            ->assertSee('[[-15.65,28.05],[-15.2,28.55]]', false);
    }

    public function test_cv_fields_are_saved_and_displayed_on_public_profile(): void
    {
        $driver = $this->seedBase();
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), [
            'step' => 'basic_profile',
            'first_name' => 'Prov', 'last_name' => 'One',
            'email' => 'prov@example.com', 'phoneNumber' => '+260971111111',
            'provider_bio' => 'Reliable local technician',
            'provider_headline' => 'Master plumber in Lusaka',
            'years_experience' => '12',
            'provider_skills' => 'Pipe fitting, Leak repair',
            'languages_known' => 'English, Nyanja',
        ])->assertRedirect();
        $driver->refresh();
        $this->assertSame('Master plumber in Lusaka', $driver->provider_headline);
        $this->assertEquals(12, $driver->years_experience);
        $this->assertSame('Pipe fitting, Leak repair', $driver->provider_skills);
        $this->assertSame('English, Nyanja', $driver->languages_known);

        $this->get(route('web.providers.show', ['id' => $driver->id]))
            ->assertOk()
            ->assertSee('Professional CV', false)
            ->assertSee('Master plumber in Lusaka', false)
            ->assertSee('12 years', false)
            ->assertSee('Pipe fitting', false)
            ->assertSee('Nyanja', false);
    }

    public function test_gps_activation_saves_lusaka_pin_and_rejects_outside_lusaka(): void
    {
        $driver = $this->seedBase();
        $this->actingAs($driver, 'provider')->postJson(route('provider.availability.toggle'), [
            'is_active_now' => 1,
            'lat' => -15.3875,
            'lng' => 28.3228,
        ])->assertOk()->assertJson(['ok' => true, 'is_active_now' => true, 'share_live_location' => true, 'gps_saved' => true]);

        $driver->refresh();
        $this->assertEquals(-15.3875, (float) $driver->provider_service_lat);
        $this->assertEquals(28.3228, (float) $driver->provider_service_lng);
        $this->assertNotNull($driver->provider_location_updated_at);

        $this->actingAs($driver, 'provider')->postJson(route('provider.availability.toggle'), [
            'is_active_now' => 1,
            'lat' => -17.8252,
            'lng' => 31.0335,
        ])->assertOk()->assertJson(['ok' => true, 'gps_saved' => false]);

        $driver->refresh();
        $this->assertEquals(-15.3875, (float) $driver->provider_service_lat);
        $this->assertEquals(28.3228, (float) $driver->provider_service_lng);
    }
}
