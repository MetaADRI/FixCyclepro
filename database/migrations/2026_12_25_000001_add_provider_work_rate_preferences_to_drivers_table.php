<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'provider_work_types')) {
                $table->json('provider_work_types')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_rate_type')) {
                $table->string('provider_rate_type', 30)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_rate_amount')) {
                $table->decimal('provider_rate_amount', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'provider_rate_currency')) {
                $table->string('provider_rate_currency', 10)->nullable()->default('ZMW');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            foreach (['provider_work_types', 'provider_rate_type', 'provider_rate_amount', 'provider_rate_currency'] as $column) {
                if (Schema::hasColumn('drivers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
