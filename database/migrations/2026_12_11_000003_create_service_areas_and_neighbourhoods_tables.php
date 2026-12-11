<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_areas')) {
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
                $table->json('boundary_json')->nullable(); // future polygon/bbox metadata
                $table->boolean('is_enabled')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('service_area_neighbourhoods')) {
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
                $table->unique(['service_area_id', 'slug']);
                $table->index(['service_area_id', 'is_enabled']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_area_neighbourhoods');
        Schema::dropIfExists('service_areas');
    }
};
