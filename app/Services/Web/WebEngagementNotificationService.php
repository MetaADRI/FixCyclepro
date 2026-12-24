<?php

namespace App\Services\Web;

use App\Models\Booking;
use App\Models\Driver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WebEngagementNotificationService
{
    public function notifyCustomer($user, Booking $booking, string $type, string $title, string $body, array $data = []): void
    {
        if (!$user || !Schema::hasTable('web_customer_notifications')) {
            return;
        }

        DB::table('web_customer_notifications')->insert([
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'driver_id' => $booking->driver_id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data_json' => !empty($data) ? json_encode($data) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function notifyProvider(Driver $provider, Booking $booking, string $type, string $title, string $body, array $data = []): void
    {
        if (!Schema::hasTable('provider_notifications')) {
            return;
        }

        DB::table('provider_notifications')->insert([
            'driver_id' => $provider->id,
            'booking_id' => $booking->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data_json' => !empty($data) ? json_encode($data) : null,
            'channel_status_json' => json_encode(['web' => 'pending']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function customerNotifications($user, int $limit = 50): array
    {
        if (!$user || !Schema::hasTable('web_customer_notifications')) {
            return [];
        }

        return DB::table('web_customer_notifications')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $data = $row->data_json;
                $data = is_string($data) ? (json_decode($data, true) ?: []) : (array) $data;

                return [
                    'id' => (int) $row->id,
                    'booking_id' => $row->booking_id !== null ? (int) $row->booking_id : null,
                    'type' => $row->type,
                    'title' => $row->title,
                    'body' => $row->body,
                    'data' => $data,
                    'read_at' => $this->dateString($row->read_at),
                    'created_at' => $this->dateString($row->created_at),
                ];
            })
            ->all();
    }

    public function markCustomerRead($user, int $notificationId): bool
    {
        if (!$user || !Schema::hasTable('web_customer_notifications')) {
            return false;
        }

        return DB::table('web_customer_notifications')
            ->where('id', $notificationId)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]) > 0;
    }

    public function providerNotifications(Driver $provider, int $limit = 50): array
    {
        if (!Schema::hasTable('provider_notifications')) {
            return [];
        }

        return DB::table('provider_notifications')
            ->where('driver_id', $provider->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $data = $row->data_json;
                $data = is_string($data) ? (json_decode($data, true) ?: []) : (array) $data;

                return [
                    'id' => (int) $row->id,
                    'booking_id' => $row->booking_id !== null ? (int) $row->booking_id : null,
                    'type' => $row->type,
                    'title' => $row->title,
                    'body' => $row->body,
                    'data' => $data,
                    'read_at' => $this->dateString($row->read_at),
                    'created_at' => $this->dateString($row->created_at),
                ];
            })
            ->all();
    }

    public function markProviderRead(Driver $provider, int $notificationId): bool
    {
        if (!Schema::hasTable('provider_notifications')) {
            return false;
        }

        return DB::table('provider_notifications')
            ->where('id', $notificationId)
            ->where('driver_id', $provider->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]) > 0;
    }

    public function unreadProviderCount(Driver $provider): int
    {
        if (!Schema::hasTable('provider_notifications')) {
            return 0;
        }

        return (int) DB::table('provider_notifications')
            ->where('driver_id', $provider->id)
            ->whereNull('read_at')
            ->count();
    }

    public function unreadCount($user): int
    {
        if (!$user || !Schema::hasTable('web_customer_notifications')) {
            return 0;
        }

        return (int) DB::table('web_customer_notifications')
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    private function dateString($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }
}
