<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'provider_onboarding_status')) {
                $table->string('provider_onboarding_status', 40)->nullable()->default('draft')->index();
            }
            if (!Schema::hasColumn('drivers', 'provider_profile_completeness')) {
                $table->unsignedTinyInteger('provider_profile_completeness')->default(0);
            }
            if (!Schema::hasColumn('drivers', 'provider_can_receive_requests')) {
                $table->boolean('provider_can_receive_requests')->default(false)->index();
            }
            if (!Schema::hasColumn('drivers', 'provider_service_radius_km')) {
                $table->decimal('provider_service_radius_km', 6, 2)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_service_lat')) {
                $table->decimal('provider_service_lat', 10, 7)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_service_lng')) {
                $table->decimal('provider_service_lng', 10, 7)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_location_updated_at')) {
                $table->timestamp('provider_location_updated_at')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_availability_json')) {
                $table->json('provider_availability_json')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_bio')) {
                $table->text('provider_bio')->nullable();
            }
        });

        if (!$this->indexExists('drivers', 'drivers_provider_geo_idx')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->index(['provider_can_receive_requests', 'provider_service_lat', 'provider_service_lng'], 'drivers_provider_geo_idx');
            });
        }
    }

    public function down()
    {
        Schema::table('drivers', function (Blueprint $table) {
            foreach (['provider_onboarding_status','provider_profile_completeness','provider_can_receive_requests','provider_service_radius_km','provider_service_lat','provider_service_lng','provider_location_updated_at','provider_availability_json','provider_bio'] as $col) {
                if (Schema::hasColumn('drivers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection()->getDriverName();
        if ($connection === 'pgsql') {
            return DB::table('pg_indexes')->where('tablename', $table)->where('indexname', $index)->exists();
        }
        return false;
    }
};
