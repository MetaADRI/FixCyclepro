<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('segments', function (Blueprint $table) {
            if (!Schema::hasColumn('segments', 'display_order')) {
                $table->integer('display_order')->default(0);
            }
            if (!Schema::hasColumn('segments', 'is_catalog_active')) {
                $table->boolean('is_catalog_active')->default(true);
            }
            if (!Schema::hasColumn('segments', 'catalog_group')) {
                $table->string('catalog_group', 100)->nullable();
            }
        });

        Schema::table('service_types', function (Blueprint $table) {
            if (!Schema::hasColumn('service_types', 'display_order')) {
                $table->integer('display_order')->default(0);
            }
            if (!Schema::hasColumn('service_types', 'is_catalog_active')) {
                $table->boolean('is_catalog_active')->default(true);
            }
            if (!Schema::hasColumn('service_types', 'icon')) {
                $table->string('icon')->nullable();
            }
            if (!Schema::hasColumn('service_types', 'credentials_recommended')) {
                $table->boolean('credentials_recommended')->default(false);
            }
        });

        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'provider_type')) {
                $table->string('provider_type', 20)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_business_name')) {
                $table->string('provider_business_name')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_credentials_status')) {
                $table->string('provider_credentials_status', 30)->default('none');
            }
            if (!Schema::hasColumn('drivers', 'provider_credentials_file')) {
                $table->string('provider_credentials_file')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_credentials_notes')) {
                $table->text('provider_credentials_notes')->nullable();
            }
        });

        Schema::table('provider_service_offerings', function (Blueprint $table) {
            if (!Schema::hasColumn('provider_service_offerings', 'pricing_unit')) {
                $table->string('pricing_unit', 20)->nullable();
            }
            if (!Schema::hasColumn('provider_service_offerings', 'price_from')) {
                $table->decimal('price_from', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('provider_service_offerings', 'price_to')) {
                $table->decimal('price_to', 12, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('provider_service_offerings', function (Blueprint $table) {
            foreach (['pricing_unit', 'price_from', 'price_to'] as $col) {
                if (Schema::hasColumn('provider_service_offerings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('drivers', function (Blueprint $table) {
            foreach (['provider_type', 'provider_business_name', 'provider_credentials_status', 'provider_credentials_file', 'provider_credentials_notes'] as $col) {
                if (Schema::hasColumn('drivers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('service_types', function (Blueprint $table) {
            foreach (['display_order', 'is_catalog_active', 'icon', 'credentials_recommended'] as $col) {
                if (Schema::hasColumn('service_types', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('segments', function (Blueprint $table) {
            foreach (['display_order', 'is_catalog_active', 'catalog_group'] as $col) {
                if (Schema::hasColumn('segments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
