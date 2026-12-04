<?php

namespace App\Services\Web;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Models\Driver;
use App\Services\Provider\ProviderJobStateService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class WebBidBookingService
{
    public function __construct(private ProviderJobStateService $states)
    {
    }

    public function create(array $data, $user): Booking
    {
        return DB::transaction(function () use ($data, $user) {
            $booking = new Booking();
            $booking->merchant_id = $user->merchant_id;
            $booking->user_id = $user->id;
            $booking->segment_id = $data['segment_id'] ?? null;
            $booking->service_type_id = $data['service_type_id'] ?? null;
            $booking->vehicle_type_id = $data['vehicle_type_id'] ?? null;
            $booking->country_area_id = $data['country_area_id'] ?? ($user->country_area_id ?? null);
            $booking->booking_type = !empty($data['later_booking_date']) ? 2 : 1;
            $booking->booking_status = ProviderJobStatus::REQUESTED;
            $booking->pickup_latitude = $data['pickup_latitude'] ?? null;
            $booking->pickup_longitude = $data['pickup_longitude'] ?? null;
            $booking->pickup_location = $data['pickup_location'] ?? null;
            $booking->drop_latitude = $data['drop_latitude'] ?? null;
            $booking->drop_longitude = $data['drop_longitude'] ?? null;
            $booking->drop_location = $data['drop_location'] ?? null;
            $booking->additional_notes = $data['description'] ?? null;
            $booking->later_booking_date = $data['later_booking_date'] ?? null;
            $booking->later_booking_time = $data['later_booking_time'] ?? null;
            if (Schema::hasColumn('bookings', 'dispatch_mode')) $booking->dispatch_mode = 'web_bid';
            if (Schema::hasColumn('bookings', 'estimate_bill') && isset($data['budget'])) $booking->estimate_bill = $data['budget'];
            $booking->platform = 2;
            $booking->save();
            $this->storeMeta($booking, $data);
            return $booking->fresh();
        });
    }

    public function update(Booking $booking, array $data): Booking
    {
        if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) {
            throw ValidationException::withMessages(['booking' => 'Request can only be edited before acceptance.']);
        }
        foreach (['service_type_id','vehicle_type_id','pickup_latitude','pickup_longitude','pickup_location','drop_latitude','drop_longitude','drop_location','later_booking_date','later_booking_time'] as $f) {
            if (array_key_exists($f, $data)) $booking->{$f} = $data[$f];
        }
        if (array_key_exists('description', $data)) $booking->additional_notes = $data['description'];
        if (Schema::hasColumn('bookings','estimate_bill') && array_key_exists('budget',$data)) $booking->estimate_bill = $data['budget'];
        $booking->booking_type = !empty($booking->later_booking_date) ? 2 : 1;
        $booking->save();
        $this->storeMeta($booking, $data);
        return $booking->fresh();
    }

    public function cancel(Booking $booking): Booking
    {
        if (in_array((int)$booking->booking_status, ProviderJobStatus::terminal(), true)) return $booking;

        $attributes = [];
        if (Schema::hasColumn('bookings','cancel_reason_code')) $attributes['cancel_reason_code'] = 'customer_cancelled_web';

        return $this->states->transition($booking, ProviderJobStatus::USER_CANCELLED, $attributes, [
            'actor_type' => 'customer',
            'actor_id' => $booking->user_id,
            'note' => 'Cancelled from the customer web app.',
        ]);
    }

    public function chooseBid(Booking $booking, BookingRequestDriver $bid): Booking
    {
        if ((int)$bid->booking_id !== (int)$booking->id) throw ValidationException::withMessages(['bid' => 'Invalid bid.']);
        if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) {
            throw ValidationException::withMessages(['booking' => 'Request is no longer open.']);
        }
        return DB::transaction(function () use ($booking, $bid) {
            $provider = Driver::where('id', $bid->driver_id)->lockForUpdate()->first();
            if (!$provider || (int)$provider->driver_admin_status !== 1 || (int)$provider->driver_delete === 1) {
                throw ValidationException::withMessages(['bid' => 'The selected provider is not available.']);
            }

            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) {
                throw ValidationException::withMessages(['booking' => 'Request is no longer open.']);
            }

            $chosenBid = BookingRequestDriver::where('id', $bid->id)
                ->where('booking_id', $booking->id)
                ->lockForUpdate()
                ->first();
            if (!$chosenBid || (int)$chosenBid->request_status === 3) {
                throw ValidationException::withMessages(['bid' => 'This bid is no longer available.']);
            }

            $this->assertNoOverlap($booking, (int)$chosenBid->driver_id);

            $attributes = ['driver_id' => $chosenBid->driver_id];
            if (Schema::hasColumn('bookings','estimate_bill') && !empty($chosenBid->bid_amount)) $attributes['estimate_bill'] = $chosenBid->bid_amount;

            $booking = $this->states->transition($booking, ProviderJobStatus::ACCEPTED, $attributes, [
                'actor_type' => 'customer',
                'actor_id' => $booking->user_id,
                'note' => 'Customer selected this bid.',
            ]);

            BookingRequestDriver::where('booking_id', $booking->id)
                ->where('id','!=',$chosenBid->id)
                ->update(['request_status' => 3]);

            $chosenBid->request_status = 2;
            $chosenBid->save();

            return $booking->fresh();
        });
    }

    private function assertNoOverlap(Booking $booking, int $providerId): void
    {
        $start = $this->bookingStart($booking);
        $end = $start->copy()->addMinutes($this->bookingDuration($booking) + $this->overlapBuffer());

        $active = Booking::where('driver_id', $providerId)
            ->where('id', '!=', $booking->id)
            ->whereNotIn('booking_status', ProviderJobStatus::terminal())
            ->get();

        foreach ($active as $existing) {
            $existingStart = $this->bookingStart($existing);
            $existingEnd = $existingStart->copy()->addMinutes($this->bookingDuration($existing) + $this->overlapBuffer());
            if ($start < $existingEnd && $end > $existingStart) {
                throw ValidationException::withMessages([
                    'bid' => 'This provider already has an overlapping booking at the requested time.',
                ]);
            }
        }
    }

    private function bookingStart(Booking $booking): Carbon
    {
        $timezone = config('app.timezone');
        if (!empty($booking->later_booking_date)) {
            $time = !empty($booking->later_booking_time) ? $booking->later_booking_time : '09:00';
            try {
                return Carbon::parse($booking->later_booking_date . ' ' . $time, $timezone);
            } catch (\Throwable $e) {
            }
        }
        if (!empty($booking->booking_timestamp)) {
            try {
                return Carbon::parse($booking->booking_timestamp, $timezone);
            } catch (\Throwable $e) {
            }
        }
        if (!empty($booking->created_at)) {
            return Carbon::parse($booking->created_at, $timezone);
        }

        return now($timezone);
    }

    private function bookingDuration(Booking $booking): int
    {
        foreach (['travel_time', 'estimate_time'] as $column) {
            $value = $booking->getAttribute($column);
            if (is_numeric($value) && (int) $value > 0) {
                return (int) $value;
            }
        }

        return max(1, (int) config('web.provider_default_job_duration_minutes', 60));
    }

    private function overlapBuffer(): int
    {
        return max(0, (int) config('web.provider_overlap_buffer_minutes', 15));
    }

    private function storeMeta(Booking $booking, array $data): void
    {
        $meta = ['urgency'=>$data['urgency']??null,'category'=>$data['category']??null,'photos'=>$data['photos']??[],'budget'=>$data['budget']??null];
        if (Schema::hasColumn('bookings', 'additional_information')) {
            $existing = $booking->additional_information;
            $existing = is_array($existing) ? $existing : (json_decode((string)$existing, true) ?: []);
            $existing['web_request'] = $meta;
            $booking->additional_information = json_encode($existing);
            $booking->save();
        }
    }
}
