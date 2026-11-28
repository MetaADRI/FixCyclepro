<?php

namespace App\Http\Controllers\Web\Customer;

use App\Enums\ProviderJobStatus;
use App\Http\Controllers\Controller;
use App\Traits\ImageTrait;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Models\CountryArea;
use App\Models\Segment;
use App\Models\ServiceType;
use App\Services\Web\WebBidBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class WebRequestController extends Controller
{
    use ImageTrait;
    public function index(Request $request)
    {
        $user = Auth::user();
        $q = Booking::query()->where('user_id', $user->id);
        if (Schema::hasColumn('bookings', 'dispatch_mode')) $q->where('dispatch_mode', 'web_bid');
        $bookings = $q->orderByDesc('id')->paginate(20);
        return view('web.app.requests', compact('bookings'));
    }

    public function create(Request $request)
    {
        $segments = Segment::query()->where(function($q){ $q->where('is_coming_soon',0)->orWhereNull('is_coming_soon'); })->orderBy('slag')->get();
        $serviceTypes = ServiceType::query()->orderBy('id')->limit(100)->get();
        $areas = CountryArea::query()->orderBy('id')->limit(100)->get();
        return view('web.app.request-create', compact('segments','serviceTypes','areas'));
    }

    public function store(Request $request, WebBidBookingService $service)
    {
        $data = $this->validateData($request);
        $data['photos'] = $this->uploadPhotos($request);
        $booking = $service->create($data, Auth::user());
        return redirect()->route('web.requests.show', $booking->id)->with('success', 'Request created.');
    }

    public function show(Request $request, $id)
    {
        $booking = $this->findOwned($id);
        $bids = BookingRequestDriver::with('Driver')->where('booking_id', $booking->id)->orderByDesc('id')->get();
        return view('web.app.request-show', compact('booking','bids'));
    }

    public function edit(Request $request, $id)
    {
        $booking = $this->findOwned($id);
        $this->ensureEditable($booking);
        $segments = Segment::query()->orderBy('slag')->get();
        $serviceTypes = ServiceType::query()->orderBy('id')->limit(100)->get();
        $areas = CountryArea::query()->orderBy('id')->limit(100)->get();
        return view('web.app.request-edit', compact('booking','segments','serviceTypes','areas'));
    }

    public function update(Request $request, WebBidBookingService $service, $id)
    {
        $booking = $this->findOwned($id);
        $this->ensureEditable($booking);
        $data = $this->validateData($request);
        $photos = $this->uploadPhotos($request);
        if (!empty($photos)) $data['photos'] = $photos;
        $service->update($booking, $data);
        return redirect()->route('web.requests.show', $booking->id)->with('success', 'Request updated.');
    }

    public function cancel(Request $request, WebBidBookingService $service, $id)
    {
        $booking = $this->findOwned($id);
        $service->cancel($booking);
        return redirect()->route('web.requests.show', $booking->id)->with('success', 'Request cancelled.');
    }

    public function bids(Request $request, $id)
    {
        $booking = $this->findOwned($id);
        $bids = BookingRequestDriver::with('Driver')->where('booking_id', $booking->id)->orderByDesc('id')->get();
        $data = $bids->map(function($bid){
            $d = $bid->Driver;
            $distance = null;
            return [
                'id'=>$bid->id,
                'amount'=>$bid->bid_amount,
                'currency'=>$bid->bid_currency ?: 'ZMW',
                'note'=>$bid->bid_note,
                'sent_at'=>optional($bid->bid_sent_at ?: $bid->created_at)->toDateTimeString(),
                'status'=>$bid->request_status,
                'driver'=> $d ? [
                    'id'=>$d->id,
                    'name'=>trim(($d->first_name??'').' '.($d->last_name??'')),
                    'rating'=>$d->rating,
                    'verified'=>(int)($d->driver_admin_status??0)===1,
                    'badge'=>$d->provider_verified_badge ?? null,
                    'distance_km'=>$distance,
                ] : null,
            ];
        });
        return response()->json(['ok'=>true,'data'=>$data]);
    }

    public function chooseBid(Request $request, WebBidBookingService $service, $id, $bidId)
    {
        $booking = $this->findOwned($id);
        $bid = BookingRequestDriver::where('booking_id',$booking->id)->findOrFail($bidId);
        $service->chooseBid($booking, $bid);
        return redirect()->route('web.requests.show', $booking->id)->with('success', 'Provider selected.');
    }

    private function findOwned($id): Booking
    {
        $q = Booking::query()->where('user_id', Auth::id())->where('id', $id);
        if (Schema::hasColumn('bookings', 'dispatch_mode')) $q->where('dispatch_mode', 'web_bid');
        return $q->firstOrFail();
    }

    private function ensureEditable(Booking $booking): void
    {
        abort_unless((int)$booking->booking_status === ProviderJobStatus::REQUESTED && empty($booking->driver_id), 403, 'Request can only be edited before acceptance.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'segment_id'=>'nullable|integer',
            'service_type_id'=>'nullable|integer',
            'vehicle_type_id'=>'nullable|integer',
            'country_area_id'=>'nullable|integer',
            'category'=>'nullable|string|max:120',
            'description'=>'nullable|string|max:2000',
            'pickup_location'=>'nullable|string|max:255',
            'pickup_latitude'=>'nullable|numeric',
            'pickup_longitude'=>'nullable|numeric',
            'drop_location'=>'nullable|string|max:255',
            'drop_latitude'=>'nullable|numeric',
            'drop_longitude'=>'nullable|numeric',
            'later_booking_date'=>'nullable|date',
            'later_booking_time'=>'nullable|string|max:50',
            'budget'=>'nullable|numeric|min:0',
            'urgency'=>'nullable|string|max:50',
            'photos.*'=>'nullable|image|max:5120',
        ]);
    }

    private function uploadPhotos(Request $request): array
    {
        $paths = [];
        foreach ((array)$request->file('photos', []) as $file) {
            if (!$file) continue;
            $uploaded = $this->uploadImage($file, 'booking', Auth::user()->merchant_id ?? null, 'single');
            if ($uploaded) $paths[] = $uploaded;
        }
        return array_values(array_filter($paths));
    }
}
