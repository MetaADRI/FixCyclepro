<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up()
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $this->createExtensionIfAvailable('cube');
            $this->createExtensionIfAvailable('earthdistance');
        }

        Schema::table('booking_request_drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_request_drivers', 'offered_at')) {
                $table->timestamp('offered_at')->nullable();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->index();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'responded_at')) {
                $table->timestamp('responded_at')->nullable();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'locked_at')) {
                $table->timestamp('locked_at')->nullable();
            }
        });

        $this->addIndexIfMissing('booking_request_drivers', ['booking_id', 'driver_id', 'request_status'], 'brd_booking_driver_status_idx');
        $this->addIndexIfMissing('booking_request_drivers', ['driver_id', 'request_status'], 'brd_driver_status_idx');
        $this->addIndexIfMissing('bookings', ['booking_status', 'country_area_id'], 'bookings_status_area_idx');
        $this->addIndexIfMissing('bookings', ['driver_id', 'booking_status'], 'bookings_driver_status_idx');
    }

    public function down()
    {
        $this->dropIndexIfExists('booking_request_drivers', 'brd_booking_driver_status_idx');
        $this->dropIndexIfExists('booking_request_drivers', 'brd_driver_status_idx');
        $this->dropIndexIfExists('bookings', 'bookings_status_area_idx');
        $this->dropIndexIfExists('bookings', 'bookings_driver_status_idx');

        Schema::table('booking_request_drivers', function (Blueprint $table) {
            foreach (['offered_at','expires_at','responded_at','locked_at'] as $col) {
                if (Schema::hasColumn('booking_request_drivers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function createExtensionIfAvailable(string $extension): void
    {
        $available = DB::selectOne('SELECT 1 FROM pg_available_extensions WHERE name = ?', [$extension]);
        if (!$available) {
            return;
        }
        $exists = DB::selectOne('SELECT 1 FROM pg_extension WHERE extname = ?', [$extension]);
        if ($exists) {
            return;
        }
        DB::statement('CREATE EXTENSION IF NOT EXISTS "' . str_replace('"', '', $extension) . '"');
    }

    private function addIndexIfMissing(string $table, array $columns, string $name): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            $exists = DB::table('pg_indexes')->where('tablename', $table)->where('indexname', $name)->exists();
            if ($exists) return;
        }
        Schema::table($table, function (Blueprint $tableBlueprint) use ($columns, $name) {
            $tableBlueprint->index($columns, $name);
        });
    }

    private function dropIndexIfExists(string $table, string $name): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            $exists = DB::table('pg_indexes')->where('tablename', $table)->where('indexname', $name)->exists();
            if (!$exists) return;
        }
        Schema::table($table, function (Blueprint $tableBlueprint) use ($name) {
            $tableBlueprint->dropIndex($name);
        });
    }
};
