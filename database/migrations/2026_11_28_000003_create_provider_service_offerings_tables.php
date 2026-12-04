<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('provider_service_offerings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id')->index();
            $table->unsignedInteger('segment_id')->nullable()->index();
            $table->unsignedInteger('service_type_id')->nullable()->index();
            $table->unsignedInteger('category_id')->nullable()->index();
            $table->string('custom_service_name')->nullable();
            $table->text('description')->nullable();
            $table->string('pricing_mode', 30)->default('quote'); // fixed/hourly/quote
            $table->decimal('price_amount', 12, 2)->nullable();
            $table->string('currency', 10)->default('ZMW');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_custom')->default(false)->index();
            $table->string('approval_status', 30)->default('approved'); // approved/pending/rejected for custom
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('CASCADE');
            $table->foreign('segment_id')->references('id')->on('segments')->onDelete('RESTRICT');
            $table->foreign('service_type_id')->references('id')->on('service_types')->onDelete('RESTRICT');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX provider_offerings_catalog_unique ON provider_service_offerings (driver_id, segment_id, service_type_id) WHERE is_custom = false");
            DB::statement("CREATE UNIQUE INDEX provider_offerings_custom_name_unique ON provider_service_offerings (driver_id, lower(custom_service_name)) WHERE is_custom = true AND custom_service_name IS NOT NULL");
        } else {
            Schema::table('provider_service_offerings', function (Blueprint $table) {
                $table->unique(['driver_id', 'segment_id', 'service_type_id'], 'provider_offerings_catalog_unique_fallback');
            });
        }

        Schema::create('provider_custom_service_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id')->index();
            $table->unsignedInteger('segment_id')->nullable()->index();
            $table->string('requested_name');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending/approved/rejected
            $table->unsignedInteger('approved_service_type_id')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('CASCADE');
            $table->foreign('segment_id')->references('id')->on('segments')->onDelete('RESTRICT');
            $table->foreign('approved_service_type_id')->references('id')->on('service_types')->onDelete('RESTRICT');
        });
    }

    public function down()
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS provider_offerings_catalog_unique');
            DB::statement('DROP INDEX IF EXISTS provider_offerings_custom_name_unique');
        }
        Schema::dropIfExists('provider_custom_service_requests');
        Schema::dropIfExists('provider_service_offerings');
    }
};
