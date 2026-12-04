<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderJobStateService
{
    public function transition(Booking $booking, int $toStatus, array $attributes = [], array $historyMeta = []): Booking
    {
        return DB::transaction(function () use ($booking, $toStatus, $attributes, $historyMeta) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $fromStatus = (int) $locked->booking_status;

            if (!ProviderJobStatus::canTransition($fromStatus, $toStatus)) {
                throw ValidationException::withMessages([
                    'booking_status' => "Invalid transition {$fromStatus} -> {$toStatus}",
                ]);
            }

            $hasHistoryColumn = Schema::hasColumn('bookings', 'booking_status_history');
            if ($hasHistoryColumn) {
                $history = $locked->booking_status_history;
                $history = is_array($history) ? $history : (json_decode((string) $history, true) ?: []);
                $entry = array_filter([
                    'booking_status' => $toStatus,
                    'booking_timestamp' => time(),
                    'from' => $fromStatus,
                    'to' => $toStatus,
                    'at' => now()->toIso8601String(),
                    'actor_type' => $historyMeta['actor_type'] ?? null,
                    'actor_id' => $historyMeta['actor_id'] ?? null,
                    'note' => $historyMeta['note'] ?? null,
                ], function ($v) { return $v !== null; });
                $history[] = $entry;
            }

            $locked->fill($attributes);
            $locked->booking_status = $toStatus;
            if ($hasHistoryColumn) {
                $locked->booking_status_history = json_encode($history);
            }
            $locked->save();

            $this->writeNormalizedHistory($locked, $fromStatus, $toStatus, $historyMeta);

            return $locked->fresh();
        });
    }

    private function writeNormalizedHistory(Booking $booking, int $fromStatus, int $toStatus, array $historyMeta): void
    {
        if (!DB::getSchemaBuilder()->hasTable('provider_job_status_histories')) {
            return;
        }
        DB::table('provider_job_status_histories')->insert([
            'booking_id' => $booking->id,
            'driver_id' => $booking->driver_id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_type' => $historyMeta['actor_type'] ?? null,
            'actor_id' => $historyMeta['actor_id'] ?? null,
            'note' => $historyMeta['note'] ?? null,
            'meta_json' => !empty($historyMeta['meta']) ? json_encode($historyMeta['meta']) : null,
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
