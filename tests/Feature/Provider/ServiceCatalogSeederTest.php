<?php

namespace Tests\Feature\Provider;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceCatalogSeederTest extends TestCase
{
    private array $tables = [
        'merchant_service_type',
        'merchant_segment',
        'service_translations',
        'segment_translations',
        'service_types',
        'segments',
        'segment_groups',
        'merchants',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->tables as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('merchants', function (Blueprint $table) {
            $table->increments('id');
            $table->string('BusinessName')->nullable();
            $table->timestamps();
        });
        Schema::create('segment_groups', function (Blueprint $table) {
            $table->increments('id');
            $table->string('group_name')->unique();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
        Schema::create('segments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slag')->unique();
            $table->unsignedInteger('segment_group_id');
            $table->integer('sub_group_for_app')->nullable();
            $table->integer('sub_group_for_admin')->nullable();
            $table->tinyInteger('is_coming_soon')->default(0);
            $table->string('name');
            $table->string('icon')->nullable();
            $table->integer('display_order')->nullable();
            $table->boolean('is_catalog_active')->default(false);
            $table->string('catalog_group')->nullable();
            $table->timestamps();
        });
        Schema::create('service_types', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('segment_id');
            $table->string('serviceName');
            $table->tinyInteger('serviceStatus')->default(1);
            $table->tinyInteger('type')->default(1);
            $table->integer('display_order')->nullable();
            $table->boolean('is_catalog_active')->default(false);
            $table->string('icon')->nullable();
            $table->boolean('credentials_recommended')->default(false);
            $table->timestamps();
            $table->unique(['segment_id', 'serviceName']);
        });
        Schema::create('segment_translations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('segment_id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->string('name');
            $table->string('locale', 10);
            $table->timestamps();
        });
        Schema::create('service_translations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('service_type_id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->string('name');
            $table->string('locale', 10);
            $table->string('description')->nullable();
        });
        Schema::create('merchant_segment', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id');
            $table->unsignedInteger('segment_id');
            $table->tinyInteger('is_coming_soon')->default(0);
            $table->integer('sequence')->nullable();
            $table->unique(['merchant_id', 'segment_id']);
        });
        Schema::create('merchant_service_type', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id');
            $table->unsignedInteger('segment_id');
            $table->unsignedInteger('service_type_id');
            $table->integer('sequence')->nullable();
            $table->unique(['merchant_id', 'service_type_id']);
        });

        DB::table('merchants')->insert([
            'BusinessName' => 'Seeder Test Merchant',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_service_catalog_seeder_is_idempotent(): void
    {
        require_once __DIR__.'/../../../database/seeders/ServiceCatalogSeeder.php';

        $seeder = new \Database\Seeders\ServiceCatalogSeeder();
        $seeder->run();

        $segmentCount = DB::table('segments')->count();
        $serviceTypeCount = DB::table('service_types')->count();
        $merchantSegmentCount = DB::table('merchant_segment')->count();
        $merchantServiceTypeCount = DB::table('merchant_service_type')->count();

        $this->assertGreaterThan(0, $segmentCount);
        $this->assertGreaterThan(0, $serviceTypeCount);
        $this->assertSame(1, (int) DB::table('service_types')->where('serviceName', 'Electrician')->count());
        $this->assertSame($segmentCount, DB::table('merchant_segment')->count());
        $this->assertSame($serviceTypeCount, DB::table('merchant_service_type')->count());

        $seeder->run();

        $this->assertSame($segmentCount, DB::table('segments')->count());
        $this->assertSame($serviceTypeCount, DB::table('service_types')->count());
        $this->assertSame($merchantSegmentCount, DB::table('merchant_segment')->count());
        $this->assertSame($merchantServiceTypeCount, DB::table('merchant_service_type')->count());
        $this->assertSame(1, (int) DB::table('service_types')->where('serviceName', 'Electrician')->count());
    }
}
