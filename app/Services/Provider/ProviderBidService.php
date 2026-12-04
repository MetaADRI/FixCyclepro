<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Models\Driver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderBidService
{
    public function __construct(private ProviderRequestFeedService $feed)
    {
    }

    public function submit(Driver $provider, int $bookingId, array $data): BookingRequestDriver
    {
        if (!$this->feed->find($provider, $bookingId)) {
            throw ValidationException::withMessages(['booking' => 'This request is no longer available.']);
        }

        return DB::transaction(function () use ($provider, $bookingId, $data) {
            $booking = Booking::where('id', $bookingId)->lockForUpdate()->first();
            if (!$booking
                || (int) $booking->booking_status !== ProviderJobStatus::REQUESTED
                || !empty($booking->driver_id)
                || !$this->isWebBid($booking)
                || (int) $booking->merchant_id !== (int) $provider->merchant_id) {
                throw ValidationException::withMessages(['booking' => 'This request is no longer available.']);
            }

            $bid = BookingRequestDriver::where('booking_id', $booking->id)
                ->where('driver_id', $provider->id)
                ->lockForUpdate()
                ->first();

            if ($bid && (int) $bid->request_status !== 1) {
                throw ValidationException::withMessages(['booking' => 'This bid can no longer be changed.']);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter a valid bid amount.']);
            }

            if (!$bid) {
                $bid = new BookingRequestDriver();
                $bid->booking_id = $booking->id;
                $bid->driver_id = $provider->id;
                $bid->request_status = 1;
            }

            if (Schema::hasColumn('booking_request_drivers', 'bid_amount')) {
                $bid->bid_amount = $amount;
            }
            if (Schema::hasColumn('booking_request_drivers', 'bid_currency')) {
                $bid->bid_currency = strtoupper($data['currency'] ?? config('web.currency', 'ZMW'));
            }
            if (Schema::hasColumn('booking_request_drivers', 'bid_note')) {
                $bid->bid_note = $data['note'] ?? null;
            }
            if (Schema::hasColumn('booking_request_drivers', 'bid_sent_at')) {
                $bid->bid_sent_at = now();
            }
            $bid->save();

            return $bid->fresh();
        });
    }

    public function existing(Driver $provider, int $bookingId): ?BookingRequestDriver
    {
        if (!Schema::hasTable('booking_request_drivers')) {
            return null;
        }

        return BookingRequestDriver::where('booking_id', $bookingId)
            ->where('driver_id', $provider->id)
            ->first();
    }

    private function isWebBid(Booking $booking): bool
    {
        return Schema::hasColumn('bookings', 'dispatch_mode')
            && $booking->dispatch_mode === 'web_bid';
    }
}
