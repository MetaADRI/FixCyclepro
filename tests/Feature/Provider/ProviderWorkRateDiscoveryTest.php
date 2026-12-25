<?php

namespace Tests\Feature\Provider;

use App\Models\Driver;
use App\Models\ProviderOnboardingDraft;
use App\Models\ProviderServiceOffering;
use App\Services\Provider\ProviderAvatarService;
use App\Services\Provider\ProviderDiscoveryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderWorkRateDiscoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        Schema::create('users', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('email')->nullable(); $table->string('password')->nullable(); $table->rememberToken(); $table->timestamps(); });
        Schema::create('merchants', function (Blueprint $table) { $table->increments('id'); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('segment_groups', function (Blueprint $table) { $table->increments('id'); $table->string('group_name'); $table->tinyInteger('status')->default(1); $table->timestamps(); });
        Schema::create('segments', function (Blueprint $table) { $table->increments('id'); $table->string('slag',50)->nullable(); $table->tinyInteger('sub_group_for_app')->nullable(); $table->tinyInteger('sub_group_for_admin')->nullable(); $table->unsignedInteger('segment_group_id'); $table->tinyInteger('is_coming_soon')->nullable(); $table->string('icon')->nullable(); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('segment_translations', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('segment_id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('locale',10)->nullable(); $table->string('name')->nullable(); $table->timestamps(); });
        Schema::create('service_types', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->unsignedInteger('segment_id')->nullable(); $table->string('serviceName')->nullable(); $table->tinyInteger('serviceStatus')->default(1); $table->timestamps(); });
        Schema::create('service_translations', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('service_type_id'); $table->unsignedInteger('merchant_id')->nullable(); $table->string('locale',10)->nullable(); $table->string('serviceName')->nullable(); $table->timestamps(); });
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
            $table->json('provider_work_types')->nullable();
            $table->string('provider_rate_type', 30)->nullable();
            $table->decimal('provider_rate_amount', 12, 2)->nullable();
            $table->string('provider_rate_currency', 10)->nullable()->default('ZMW');
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('driver_segment', function (Blueprint $table) { $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id'); });
        Schema::create('driver_service_type', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id'); $table->timestamps(); });
        Schema::create('provider_onboarding_drafts', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->string('current_step', 60)->default('basic_profile'); $table->json('payload_json')->nullable(); $table->unsignedTinyInteger('completeness_percent')->default(0); $table->timestamp('submitted_at')->nullable(); $table->timestamp('last_saved_at')->nullable(); $table->timestamps(); $table->unique('driver_id'); });
        Schema::create('provider_service_offerings', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id')->nullable();
            $table->string('custom_service_name')->nullable(); $table->text('description')->nullable(); $table->string('pricing_mode', 30)->default('quote');
            $table->string('pricing_unit', 30)->nullable(); $table->decimal('price_amount', 12, 2)->nullable(); $table->decimal('price_from', 12, 2)->nullable(); $table->decimal('price_to', 12, 2)->nullable();
            $table->string('currency', 10)->default('ZMW'); $table->boolean('is_active')->default(true); $table->boolean('is_custom')->default(false);
            $table->string('approval_status', 30)->default('approved'); $table->timestamps();
        });
        Schema::create('provider_custom_service_requests', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->string('requested_name'); $table->text('description')->nullable(); $table->string('status', 30)->default('pending'); $table->unsignedInteger('approved_service_type_id')->nullable(); $table->unsignedInteger('reviewed_by')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->text('admin_notes')->nullable(); $table->timestamps();
        });
    }

    protected function tearDown(): void { $this->dropTables(); parent::tearDown(); }

    private function dropTables(): void
    {
        foreach (['provider_custom_service_requests','provider_service_offerings','provider_onboarding_drafts','driver_service_type','driver_segment','drivers','service_area_neighbourhoods','service_areas','merchant_service_type','merchant_segment','service_types','service_translations','segment_translations','segments','segment_groups','merchants','users'] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            else Schema::dropIfExists($table);
        }
    }

    private function seedBase(): array
    {
        $merchantId = DB::table('merchants')->insertGetId(['name' => 'M', 'created_at'=>now(),'updated_at'=>now()]);
        $groupId = DB::table('segment_groups')->insertGetId(['group_name' => 'HANDYMAN', 'status'=>1, 'created_at'=>now(),'updated_at'=>now()]);
        $segmentId = DB::table('segments')->insertGetId(['slag'=>'SATELLITE','segment_group_id'=>$groupId,'sub_group_for_app'=>2,'sub_group_for_admin'=>2,'is_coming_soon'=>0,'name'=>'Satellite Installer','created_at'=>now(),'updated_at'=>now()]);
        DB::table('merchant_segment')->insert(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'segment_icon'=>null]);
        $serviceTypeId = DB::table('service_types')->insertGetId(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'serviceName'=>'Dish Installation','serviceStatus'=>1,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('merchant_service_type')->insert(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'service_type_id'=>$serviceTypeId]);
        DB::table('service_areas')->insert([
            'id'=>1,'name'=>'Lusaka','slug'=>'lusaka','city'=>'Lusaka','center_lat'=>-15.3875,'center_lng'=>28.3228,
            'min_lat'=>-15.65,'max_lat'=>-15.20,'min_lng'=>28.05,'max_lng'=>28.55,'default_radius_km'=>20,'max_radius_km'=>30,'is_enabled'=>true,'sort_order'=>0,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        return compact('merchantId','segmentId','serviceTypeId');
    }

    private function makeProvider(array $base, string $first, string $last, array $attrs = []): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = $base['merchantId'];
        $driver->first_name = $first; $driver->last_name = $last;
        $driver->email = strtolower($first.$last).'@example.com';
        $driver->phoneNumber = '+260971'.random_int(100000,999999);
        $driver->password = Hash::make('Password123!');
        $driver->driver_admin_status = 1;
        $driver->provider_can_receive_requests = true;
        $driver->is_active_now = true;
        $driver->last_seen_at = now();
        $driver->provider_service_lat = -15.3875;
        $driver->provider_service_lng = 28.3228;
        $driver->provider_service_radius_km = 20;
        $driver->provider_work_types = ['piecework'];
        $driver->provider_rate_type = 'per_hour';
        $driver->provider_rate_amount = 20;
        foreach ($attrs as $k => $v) { $driver->$k = $v; }
        $driver->save();
        DB::table('driver_segment')->insert(['driver_id'=>$driver->id,'segment_id'=>$base['segmentId']]);
        DB::table('driver_service_type')->insert(['driver_id'=>$driver->id,'segment_id'=>$base['segmentId'],'service_type_id'=>$base['serviceTypeId'],'created_at'=>now(),'updated_at'=>now()]);
        return $driver->fresh();
    }

    public function test_onboarding_persists_work_types_and_rate_preferences(): void
    {
        $base = $this->seedBase();
        $driver = $this->makeProvider($base, 'Dish', 'Tech');
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), [
            'step'=>'basic_profile','first_name'=>'Dish','last_name'=>'Tech',
            'email'=>$driver->email,'phoneNumber'=>$driver->phoneNumber,
            'provider_work_types'=>['piecework','freelance'],
            'provider_rate_type'=>'per_hour','provider_rate_amount'=>30,
        ])->assertRedirect();

        $driver->refresh();
        $this->assertEquals(['piecework','freelance'], $driver->provider_work_types);
        $this->assertEquals('per_hour', $driver->provider_rate_type);
        $this->assertEquals(30, (float) $driver->provider_rate_amount);
        $draft = ProviderOnboardingDraft::where('driver_id', $driver->id)->first();
        $this->assertNotNull($draft);
        $this->assertEquals(['piecework','freelance'], data_get($draft->payload_json, 'basic_profile.provider_work_types'));
        $this->assertEquals(30, (float) data_get($draft->payload_json, 'basic_profile.provider_rate_amount'));
    }

    public function test_rate_guidance_and_formatting(): void
    {
        $this->assertEquals(20, ProviderServiceOffering::rateGuidance('per_hour')['too_low']);
        $this->assertEquals('ZMW 30 / hour', ProviderServiceOffering::formatRate(30, 'per_hour'));
        $this->assertEquals('ZMW 250 / completed job', ProviderServiceOffering::formatRate(250, 'per_job'));
        $this->assertNull(ProviderServiceOffering::formatRate(null, 'per_hour'));
    }

    public function test_discovery_filters_by_rate_type_and_work_type_with_unique_avatars(): void
    {
        $base = $this->seedBase();
        $hourly = $this->makeProvider($base, 'Chipo', 'Banda', ['provider_rate_type'=>'per_hour','provider_rate_amount'=>25,'provider_work_types'=>['piecework']]);
        $job = $this->makeProvider($base, 'Mwansa', 'Phiri', ['provider_rate_type'=>'per_job','provider_rate_amount'=>250,'provider_work_types'=>['part_time']]);
        $weekly = $this->makeProvider($base, 'Thandi', 'Zulu', ['provider_rate_type'=>'per_week','provider_rate_amount'=>1000,'provider_work_types'=>['full_time']]);

        $discovery = app(ProviderDiscoveryService::class);
        $filters = ['lat'=>-15.3875,'lng'=>28.3228,'radius_km'=>20,'include_offline'=>false];
        $all = $discovery->findActiveProviders($filters);
        $this->assertCount(3, $all['providers']);
        $byId = collect($all['providers'])->keyBy('id');
        $this->assertEquals('ZMW 25 / hour', $byId[$hourly->id]['rate_display']);
        $this->assertEquals('ZMW 250 / completed job', $byId[$job->id]['rate_display']);
        $this->assertContains('piecework', $byId[$hourly->id]['work_types']);
        $this->assertStringStartsWith('data:image/svg+xml;utf8,', $byId[$hourly->id]['avatar']);
        $this->assertNotEquals($byId[$hourly->id]['avatar'], $byId[$job->id]['avatar']);
        $this->assertNotEquals($byId[$hourly->id]['marker_color'], $byId[$job->id]['marker_color']);

        $onlyHourly = $discovery->findActiveProviders($filters + ['rate_type'=>'per_hour']);
        $this->assertCount(1, $onlyHourly['providers']);
        $this->assertEquals($hourly->id, $onlyHourly['providers'][0]['id']);

        $onlyFullTime = $discovery->findActiveProviders($filters + ['work_type'=>'full_time']);
        $this->assertCount(1, $onlyFullTime['providers']);
        $this->assertEquals($weekly->id, $onlyFullTime['providers'][0]['id']);

        $cheapest = $discovery->findActiveProviders($filters + ['sort'=>'price']);
        $this->assertEquals($hourly->id, $cheapest['providers'][0]['id']);

        $maxPrice = $discovery->findActiveProviders($filters + ['max_price'=>30]);
        $this->assertCount(1, $maxPrice['providers']);
        $this->assertEquals($hourly->id, $maxPrice['providers'][0]['id']);
    }

    public function test_avatar_service_creates_distinct_identifiable_avatars(): void
    {
        $svc = app(ProviderAvatarService::class);
        $a = $svc->avatarDataUri(11, 'Chipo Banda');
        $b = $svc->avatarDataUri(12, 'Mwansa Phiri');
        $this->assertNotEquals($a, $b);
        $this->assertNotEquals($svc->colorFor(11), $svc->colorFor(12));
        $this->assertEquals('CB', $svc->initials('Chipo Banda'));
        $this->assertStringContainsString('CB', urldecode($a));
    }

    public function test_customer_provider_profile_includes_rate_and_work_types(): void
    {
        $base = $this->seedBase();
        $driver = $this->makeProvider($base, 'Satellite', 'Pro', ['provider_rate_type'=>'per_job','provider_rate_amount'=>180,'provider_work_types'=>['piecework','freelance']]);
        $this->get('/app/providers/'.$driver->id)->assertOk()
            ->assertSee('ZMW 180 / completed job')
            ->assertSee('Once-off / piecework');
    }
}
