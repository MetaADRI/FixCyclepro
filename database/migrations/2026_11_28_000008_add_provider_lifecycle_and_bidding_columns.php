<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'provider_substatus')) {
                $table->string('provider_substatus', 40)->nullable(); // on_the_way, no_show, disputed etc.
            }
            if (!Schema::hasColumn('bookings', 'customer_confirmed_at')) {
                $table->timestamp('customer_confirmed_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'auto_confirm_at')) {
                $table->timestamp('auto_confirm_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'cancel_reason_code')) {
                $table->string('cancel_reason_code', 60)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'dispute_status')) {
                $table->string('dispute_status', 40)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'dispute_opened_at')) {
                $table->timestamp('dispute_opened_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'dispatch_mode')) {
                $table->string('dispatch_mode', 30)->nullable(); // legacy_first_accept | web_bid
            }
        });

        Schema::table('booking_request_drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_request_drivers', 'bid_amount')) {
                $table->decimal('bid_amount', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'bid_currency')) {
                $table->string('bid_currency', 10)->nullable();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'bid_note')) {
                $table->text('bid_note')->nullable();
            }
            if (!Schema::hasColumn('booking_request_drivers', 'bid_sent_at')) {
                $table->timestamp('bid_sent_at')->nullable();
            }
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("CREATE INDEX bookings_provider_substatus_not_null_idx ON bookings (provider_substatus) WHERE provider_substatus IS NOT NULL");
            DB::statement("CREATE INDEX bookings_customer_confirmed_at_not_null_idx ON bookings (customer_confirmed_at) WHERE customer_confirmed_at IS NOT NULL");
            DB::statement("CREATE INDEX bookings_auto_confirm_pending_idx ON bookings (auto_confirm_at) WHERE customer_confirmed_at IS NULL AND auto_confirm_at IS NOT NULL");
            DB::statement("CREATE INDEX bookings_cancel_reason_code_not_null_idx ON bookings (cancel_reason_code) WHERE cancel_reason_code IS NOT NULL");
            DB::statement("CREATE INDEX bookings_dispute_status_not_null_idx ON bookings (dispute_status) WHERE dispute_status IS NOT NULL");
            DB::statement("CREATE INDEX bookings_dispute_opened_at_not_null_idx ON bookings (dispute_opened_at) WHERE dispute_opened_at IS NOT NULL");
            DB::statement("CREATE INDEX bookings_dispatch_mode_not_null_idx ON bookings (dispatch_mode) WHERE dispatch_mode IS NOT NULL");
            DB::statement("CREATE INDEX brd_bid_sent_at_not_null_idx ON booking_request_drivers (bid_sent_at) WHERE bid_sent_at IS NOT NULL");
        } else {
            Schema::table('bookings', function (Blueprint $table) {
                $table->index('provider_substatus');
                $table->index('customer_confirmed_at');
                $table->index('auto_confirm_at');
                $table->index('cancel_reason_code');
                $table->index('dispute_status');
                $table->index('dispute_opened_at');
                $table->index('dispatch_mode');
            });
            Schema::table('booking_request_drivers', function (Blueprint $table) {
                $table->index('bid_sent_at');
            });
        }
    }

    public function down()
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS bookings_provider_substatus_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_customer_confirmed_at_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_auto_confirm_pending_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_cancel_reason_code_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_dispute_status_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_dispute_opened_at_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS bookings_dispatch_mode_not_null_idx');
            DB::statement('DROP INDEX IF EXISTS brd_bid_sent_at_not_null_idx');
        }

        Schema::table('booking_request_drivers', function (Blueprint $table) {
            foreach (['bid_amount','bid_currency','bid_note','bid_sent_at'] as $col) {
                if (Schema::hasColumn('booking_request_drivers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['provider_substatus','customer_confirmed_at','auto_confirm_at','cancel_reason_code','dispute_status','dispute_opened_at','dispatch_mode'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
