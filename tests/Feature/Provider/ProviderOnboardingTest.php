<?php

namespace Tests\Feature\Provider;

use App\Models\Driver;
use App\Models\ProviderOnboardingDraft;
use App\Models\Segment;
use App\Models\SegmentGroup;
use App\Models\ServiceType;
use App\Models\Merchant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderOnboardingTest extends TestCase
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
            $table->string('provider_onboarding_status',40)->nullable()->default('draft');
            $table->unsignedTinyInteger('provider_profile_completeness')->default(0);
            $table->boolean('provider_can_receive_requests')->default(false);
            $table->decimal('provider_service_radius_km',6,2)->nullable();
            $table->decimal('provider_service_lat',10,7)->nullable();
            $table->decimal('provider_service_lng',10,7)->nullable();
            $table->timestamp('provider_location_updated_at')->nullable();
            $table->json('provider_availability_json')->nullable();
            $table->text('provider_bio')->nullable();
            $table->string('provider_headline')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->text('provider_skills')->nullable();
            $table->text('languages_known')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->string('profile_image')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('driver_segment', function (Blueprint $table) { $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id'); });
        Schema::create('driver_service_type', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id'); $table->timestamps(); });
        Schema::create('provider_onboarding_drafts', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('driver_id'); $table->string('current_step',60)->default('basic_profile'); $table->json('payload_json')->nullable(); $table->unsignedTinyInteger('completeness_percent')->default(0); $table->timestamp('submitted_at')->nullable(); $table->timestamp('last_saved_at')->nullable(); $table->timestamps(); $table->unique('driver_id');
        });
        Schema::create('provider_service_offerings', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->unsignedInteger('service_type_id')->nullable(); $table->unsignedInteger('category_id')->nullable(); $table->string('custom_service_name')->nullable(); $table->text('description')->nullable(); $table->string('pricing_mode',30)->default('quote'); $table->decimal('price_amount',12,2)->nullable(); $table->string('currency',10)->default('ZMW'); $table->boolean('is_active')->default(true); $table->boolean('is_custom')->default(false); $table->string('approval_status',30)->default('approved'); $table->timestamps();
        });
        Schema::create('provider_custom_service_requests', function (Blueprint $table) {
            $table->increments('id'); $table->unsignedInteger('driver_id'); $table->unsignedInteger('segment_id')->nullable(); $table->string('requested_name'); $table->text('description')->nullable(); $table->string('status',30)->default('pending'); $table->unsignedInteger('approved_service_type_id')->nullable(); $table->unsignedInteger('reviewed_by')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->text('admin_notes')->nullable(); $table->timestamps();
        });
        Schema::create('driver_vehicles', function (Blueprint $table) { $table->increments('id'); $table->unsignedInteger('merchant_id')->nullable(); $table->unsignedInteger('driver_id')->nullable(); $table->unsignedInteger('owner_id')->nullable(); $table->unsignedInteger('vehicle_type_id')->nullable(); $table->string('vehicle_number')->nullable(); $table->string('vehicle_color')->nullable(); $table->string('vehicle_image')->nullable(); $table->string('vehicle_number_plate_image')->nullable(); $table->unsignedInteger('vehicle_verification_status')->default(2); $table->tinyInteger('reject_reason_id')->nullable(); $table->unsignedInteger('total_seats')->nullable(); $table->unsignedInteger('shareCode')->nullable(); $table->timestamps(); });
        Schema::create('driver_driver_vehicle', function (Blueprint $table) { $table->unsignedInteger('driver_id'); $table->unsignedInteger('driver_vehicle_id'); $table->tinyInteger('vehicle_active_status')->default(1); });
    }

    protected function tearDown(): void { $this->dropTables(); parent::tearDown(); }
    private function dropTables(): void
    {
        foreach (['driver_driver_vehicle','driver_vehicles','provider_custom_service_requests','provider_service_offerings','provider_onboarding_drafts','driver_service_type','driver_segment','drivers','merchant_service_type','merchant_segment','service_types','service_translations','segment_translations','segments','segment_groups','merchants','users'] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            else Schema::dropIfExists($table);
        }
    }

    private function seedBase(): array
    {
        $merchantId = DB::table('merchants')->insertGetId(['name' => 'M', 'created_at'=>now(),'updated_at'=>now()]);
        $groupId = DB::table('segment_groups')->insertGetId(['group_name' => 'HANDYMAN', 'status'=>1, 'created_at'=>now(),'updated_at'=>now()]);
        $segmentId = DB::table('segments')->insertGetId(['slag'=>'PLUMBER','segment_group_id'=>$groupId,'sub_group_for_app'=>2,'sub_group_for_admin'=>2,'is_coming_soon'=>0,'name'=>'Plumber','created_at'=>now(),'updated_at'=>now()]);
        DB::table('merchant_segment')->insert(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'segment_icon'=>null]);
        $serviceTypeId = DB::table('service_types')->insertGetId(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'serviceName'=>'Pipe Fix','serviceStatus'=>1,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('merchant_service_type')->insert(['merchant_id'=>$merchantId,'segment_id'=>$segmentId,'service_type_id'=>$serviceTypeId]);
        $driver = new Driver();
        $driver->merchant_id = $merchantId; $driver->first_name='Prov'; $driver->last_name='One'; $driver->email='prov@example.com'; $driver->phoneNumber='+260971111111'; $driver->password=Hash::make('Password123!'); $driver->driver_admin_status=1; $driver->save();
        return compact('merchantId','segmentId','serviceTypeId','driver');
    }

    public function test_provider_can_save_onboarding_draft_and_resume(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')
            ->post(route('provider.onboarding.save'), ['step'=>'basic_profile','first_name'=>'Prov','last_name'=>'One','email'=>'prov@example.com','phoneNumber'=>'+260971111111','provider_bio'=>'Bio'])
            ->assertRedirect();
        $draft = ProviderOnboardingDraft::where('driver_id', $driver->id)->first();
        $this->assertNotNull($draft);
        $this->assertEquals('Bio', data_get($draft->payload_json, 'basic_profile.provider_bio'));
        $this->actingAs($driver, 'provider')->get(route('provider.onboarding.index'))->assertOk()->assertSee('Set up your provider profile');
    }

    public function test_category_aware_non_transport_does_not_require_vehicle(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step'=>'services','segment_ids'=>[$base['segmentId']],'service_type_ids'=>[$base['serviceTypeId']]]);
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step'=>'location','provider_service_lat'=>-15.3875,'provider_service_lng'=>28.3228,'provider_service_radius_km'=>20]);
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step'=>'availability','availability'=>['monday'=>['enabled'=>1,'start'=>'08:00','end'=>'17:00']]]);
        $draft = ProviderOnboardingDraft::where('driver_id',$driver->id)->first();
        $service = app(\App\Services\Provider\ProviderOnboardingService::class);
        $steps = $service->stepsFor($driver, $draft->payload_json);
        $this->assertNotContains('vehicle_docs', $steps);
    }

    public function test_incomplete_provider_redirected_to_onboarding(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')->get(route('provider.dashboard'))->assertRedirect(route('provider.onboarding.index'));
    }

    public function test_basic_profile_validation_requires_first_name(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')
            ->from(route('provider.onboarding.index', ['step' => 'basic_profile']))
            ->post(route('provider.onboarding.save'), ['step' => 'basic_profile', 'first_name' => '', 'phoneNumber' => '+260971111111'])
            ->assertRedirect(route('provider.onboarding.index', ['step' => 'basic_profile']))
            ->assertSessionHasErrors('first_name');
    }

    public function test_services_validation_requires_at_least_one_segment(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')
            ->from(route('provider.onboarding.index', ['step' => 'services']))
            ->post(route('provider.onboarding.save'), ['step' => 'services', 'segment_ids' => []])
            ->assertRedirect(route('provider.onboarding.index', ['step' => 'services']))
            ->assertSessionHasErrors('segment_ids');
    }

    public function test_location_validation_rejects_invalid_coordinates_and_radius(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')
            ->from(route('provider.onboarding.index', ['step' => 'location']))
            ->post(route('provider.onboarding.save'), ['step' => 'location', 'provider_service_lat' => 999, 'provider_service_lng' => 999, 'provider_service_radius_km' => 0])
            ->assertRedirect(route('provider.onboarding.index', ['step' => 'location']))
            ->assertSessionHasErrors(['provider_service_lat', 'provider_service_lng', 'provider_service_radius_km']);
    }

    public function test_transport_segment_requires_vehicle_step_and_docs(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $taxiGroupId = DB::table('segment_groups')->insertGetId(['group_name' => 'TAXI', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $taxiSegmentId = DB::table('segments')->insertGetId(['slag' => 'TAXI', 'segment_group_id' => $taxiGroupId, 'sub_group_for_app' => 1, 'sub_group_for_admin' => 1, 'is_coming_soon' => 0, 'name' => 'Taxi', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('merchant_segment')->insert(['merchant_id' => $base['merchantId'], 'segment_id' => $taxiSegmentId, 'segment_icon' => null]);

        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step' => 'services', 'segment_ids' => [$taxiSegmentId], 'service_type_ids' => []]);
        $draft = ProviderOnboardingDraft::where('driver_id', $driver->id)->first();
        $seg = \App\Models\Segment::with('SegmentGroup')->find($taxiSegmentId);
        $this->assertSame('TAXI', strtoupper((string) optional($seg->SegmentGroup)->group_name));
        $service = app(\App\Services\Provider\ProviderOnboardingService::class);
        $this->assertTrue($service->requiresVehicle($driver, $draft->payload_json), json_encode($draft->payload_json));
        $steps = $service->stepsFor($driver, $draft->payload_json);
        $this->assertContains('vehicle_docs', $steps);

        $this->actingAs($driver, 'provider')
            ->from(route('provider.onboarding.index', ['step' => 'vehicle_docs']))
            ->post(route('provider.onboarding.save'), ['step' => 'vehicle_docs', 'vehicle_number' => ''])
            ->assertRedirect(route('provider.onboarding.index', ['step' => 'vehicle_docs']))
            ->assertSessionHasErrors('vehicle_number');
    }

    public function test_provider_can_receive_requests_false_until_complete_and_true_after_submit(): void
    {
        $base = $this->seedBase();
        $driver = $base['driver'];
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step' => 'basic_profile', 'first_name' => 'Prov', 'last_name' => 'One', 'email' => 'prov@example.com', 'phoneNumber' => '+260971111111', 'provider_bio' => 'Bio']);
        $driver->refresh();
        $this->assertFalse((bool) $driver->provider_can_receive_requests);

        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step' => 'services', 'segment_ids' => [$base['segmentId']], 'service_type_ids' => [$base['serviceTypeId']]]);
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step' => 'location', 'provider_service_lat' => -15.3875, 'provider_service_lng' => 28.3228, 'provider_service_radius_km' => 20]);
        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.save'), ['step' => 'availability', 'availability' => ['monday' => ['enabled' => 1, 'start' => '08:00', 'end' => '17:00']]]);
        $driver->refresh();
        $this->assertFalse((bool) $driver->provider_can_receive_requests, 'Flag must remain false until explicit submit/completion flow.');

        $this->actingAs($driver, 'provider')->post(route('provider.onboarding.submit'))->assertRedirect(route('provider.dashboard'));
        $driver->refresh();
        $this->assertTrue((bool) $driver->provider_can_receive_requests);
        $this->assertSame('submitted', $driver->provider_onboarding_status);
    }
}

