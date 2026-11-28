<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderFoundationSeeder extends Seeder
{
    public function run()
    {
        $now = now();
        $merchantId = DB::table('merchants')->orderBy('id')->value('id');
        if (!$merchantId) {
            return;
        }

        if (Schema::hasTable('booking_configurations')) {
            $update = ['updated_at' => $now];
            if (Schema::hasColumn('booking_configurations', 'normal_ride_now_radius')) {
                // leave existing behavior; provider radius stored on drivers/settings
            }
            if (count($update) > 1) {
                DB::table('booking_configurations')->where('merchant_id', $merchantId)->update($update);
            }
        }

        // Seed default provider settings into configurations JSON-safe columns if present later; currently use app config fallback.
    }
}

