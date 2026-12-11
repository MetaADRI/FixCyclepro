<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drivers')) {
            return;
        }
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'is_active_now')) {
                $table->boolean('is_active_now')->default(false);
            }
            if (!Schema::hasColumn('drivers', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'active_since_at')) {
                $table->timestamp('active_since_at')->nullable();
            }
            if (!Schema::hasColumn('drivers', 'share_live_location')) {
                $table->boolean('share_live_location')->default(false);
            }
            if (!Schema::hasColumn('drivers', 'live_lat')) {
                $table->decimal('live_lat', 10, 7)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'live_lng')) {
                $table->decimal('live_lng', 10, 7)->nullable();
            }
            if (!Schema::hasColumn('drivers', 'location_source')) {
                $table->string('location_source', 20)->nullable();
            }
        });

        Schema::table('drivers', function (Blueprint $table) {
            if (Schema::hasColumn('drivers', 'is_active_now')) {
                try { $table->index('is_active_now', 'drivers_is_active_now_idx'); } catch (\Throwable $e) {}
            }
            if (Schema::hasColumn('drivers', 'last_seen_at')) {
                try { $table->index('last_seen_at', 'drivers_last_seen_at_idx'); } catch (\Throwable $e) {}
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('drivers')) {
            return;
        }
        Schema::table('drivers', function (Blueprint $table) {
            foreach (['location_source','live_lng','live_lat','share_live_location','active_since_at','last_seen_at','is_active_now'] as $col) {
                if (Schema::hasColumn('drivers', $col)) {
                    try { $table->dropColumn($col); } catch (\Throwable $e) {}
                }
            }
        });
    }
};
