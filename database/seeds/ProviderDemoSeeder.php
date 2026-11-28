<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderDemoSeeder extends Seeder
{
    public function run()
    {
        $now = now();
        $merchantId = DB::table('merchants')->orderBy('id')->value('id');
        $driverId = DB::table('drivers')->where('merchant_id', $merchantId)->orderBy('id')->value('id');
        $userId = Schema::hasTable('users') ? DB::table('users')->where('merchant_id', $merchantId)->orderBy('id')->value('id') : null;

        if (!$merchantId || !$driverId) return;

        if (Schema::hasTable('provider_onboarding_drafts')) {
            DB::table('provider_onboarding_drafts')->updateOrInsert(
                ['driver_id' => $driverId],
                [
                    'current_step' => 'review',
                    'payload_json' => json_encode(['seeded' => true, 'currency' => 'ZMW']),
                    'completeness_percent' => 40,
                    'last_saved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $segmentId = Schema::hasTable('segments') ? DB::table('segments')->orderBy('id')->value('id') : null;
        $serviceTypeId = Schema::hasTable('service_types') ? DB::table('service_types')->orderBy('id')->value('id') : null;
        if (Schema::hasTable('provider_service_offerings') && $segmentId) {
            DB::table('provider_service_offerings')->updateOrInsert(
                ['driver_id' => $driverId, 'segment_id' => $segmentId, 'service_type_id' => $serviceTypeId, 'custom_service_name' => null],
                [
                    'category_id' => null,
                    'description' => 'Seeded provider offering',
                    'pricing_mode' => 'quote',
                    'price_amount' => null,
                    'currency' => 'ZMW',
                    'is_active' => true,
                    'is_custom' => false,
                    'approval_status' => 'approved',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        if (Schema::hasTable('provider_credibility_scores')) {
            DB::table('provider_credibility_scores')->updateOrInsert(
                ['driver_id' => $driverId],
                [
                    'average_rating' => 0,
                    'bayesian_rating' => 0,
                    'ratings_count' => 0,
                    'completed_jobs_count' => 0,
                    'cancelled_jobs_count' => 0,
                    'completion_rate' => 0,
                    'response_rate' => 0,
                    'badge' => 'new',
                    'last_calculated_at' => $now,
                    'meta_json' => json_encode(['seeded' => true, 'user_id' => $userId]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}

