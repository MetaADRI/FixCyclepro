<?php

namespace Tests\Feature\Provider;

use App\Models\ServiceArea;
use App\Services\Provider\ServiceAreaService;
require_once __DIR__ . '/../../../database/seeders/ServiceAreaSeeder.php';
use Database\Seeders\ServiceAreaSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceAreaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        Schema::create('service_areas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->decimal('default_radius_km', 6, 2)->default(10);
            $table->decimal('max_radius_km', 6, 2)->default(30);
            $table->decimal('min_lat', 10, 7)->nullable();
            $table->decimal('max_lat', 10, 7)->nullable();
            $table->decimal('min_lng', 10, 7)->nullable();
            $table->decimal('max_lng', 10, 7)->nullable();
            $table->json('boundary_json')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('service_area_neighbourhoods', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('service_area_id');
            $table->string('name');
            $table->string('slug');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    protected function tearDown(): void { $this->dropTables(); parent::tearDown(); }
    private function dropTables(): void
    {
        foreach (['service_area_neighbourhoods','service_areas'] as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            else Schema::dropIfExists($table);
        }
    }

    public function test_seeder_creates_lusaka_enabled_and_other_cities_disabled(): void
    {
        (new ServiceAreaSeeder())->run();
        (new ServiceAreaSeeder())->run(); // idempotent

        $lusaka = ServiceArea::where('slug','lusaka')->first();
        $this->assertNotNull($lusaka);
        $this->assertTrue((bool)$lusaka->is_enabled);
        $this->assertEquals(10.0, (float)$lusaka->default_radius_km);
        $this->assertEquals(-15.4167, (float)$lusaka->center_lat);

        $this->assertSame(1, ServiceArea::where('slug','lusaka')->count());
        $this->assertFalse((bool)ServiceArea::where('slug','kafue')->first()->is_enabled);
        $this->assertFalse((bool)ServiceArea::where('slug','ndola')->first()->is_enabled);
        $this->assertFalse((bool)ServiceArea::where('slug','kitwe')->first()->is_enabled);
        $this->assertFalse((bool)ServiceArea::where('slug','livingstone')->first()->is_enabled);
    }

    public function test_lusaka_neighbourhoods_seeded(): void
    {
        (new ServiceAreaSeeder())->run();
        $lusaka = ServiceArea::where('slug','lusaka')->first();
        $names = DB::table('service_area_neighbourhoods')->where('service_area_id',$lusaka->id)->pluck('name')->all();
        foreach (['Kabulonga','Woodlands','Chilenje','Matero','Kalingalinga','Kabwata','Garden','Chelston','Roma','Olympia','Northmead','Avondale','Chawama','Emmasdale','Libala','Chainda','Makeni','Chamba Valley'] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_point_inside_enabled_lusaka_and_outside_rejected(): void
    {
        (new ServiceAreaSeeder())->run();
        $svc = app(ServiceAreaService::class);

        $this->assertNotNull($svc->findEnabledAreaForPoint(-15.4167, 28.2833));
        $this->assertNull($svc->findEnabledAreaForPoint(-12.9587, 28.6366)); // Ndola disabled
        $this->assertFalse($svc->canParticipateAt(-12.9587, 28.6366));
        $this->assertTrue($svc->canParticipateAt(-15.43, 28.33));
        $this->assertStringContainsString('not in your area yet', $svc->notInAreaMessage());
    }
}
