<?php

namespace App\Services\Web;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class WebBidBookingService
{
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
        $booking->booking_status = ProviderJobStatus::USER_CANCELLED;
        if (Schema::hasColumn('bookings','cancel_reason_code')) $booking->cancel_reason_code = 'customer_cancelled_web';
        $booking->save();
        return $booking;
    }

    public function chooseBid(Booking $booking, BookingRequestDriver $bid): Booking
    {
        if ((int)$bid->booking_id !== (int)$booking->id) throw ValidationException::withMessages(['bid' => 'Invalid bid.']);
        if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) {
            throw ValidationException::withMessages(['booking' => 'Request is no longer open.']);
        }
        return DB::transaction(function () use ($booking, $bid) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) {
                throw ValidationException::withMessages(['booking' => 'Request is no longer open.']);
            }
            $booking->driver_id = $bid->driver_id;
            $booking->booking_status = ProviderJobStatus::ACCEPTED;
            if (Schema::hasColumn('bookings','estimate_bill') && !empty($bid->bid_amount)) $booking->estimate_bill = $bid->bid_amount;
            $booking->save();
            BookingRequestDriver::where('booking_id', $booking->id)->where('id','!=',$bid->id)->update(['request_status' => 3]);
            $bid->request_status = 1;
            $bid->save();
            return $booking->fresh();
        });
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
