<?php

namespace App\Http\Controllers\Api\Web;

use App\Enums\ProviderJobStatus;
use App\Http\Controllers\Controller;
use App\Traits\ImageTrait;
use App\Models\Booking;
use App\Models\BookingRequestDriver;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Web\WebBidBookingService;
use App\Traits\ApiResponseTrait;
use App\Traits\MerchantTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebBidController extends Controller
{
    use ApiResponseTrait, MerchantTrait, ImageTrait;

    public function index(Request $request)
    {
        $user = $request->user('api');
        $q = Booking::query()->where('user_id', $user->id);
        if (Schema::hasColumn('bookings','dispatch_mode')) $q->where('dispatch_mode','web_bid');
        $items = $q->orderByDesc('id')->limit(50)->get()->map(fn($b)=>$this->bookingPayload($b));
        return $this->successResponse('OK', $items);
    }

    public function store(Request $request, WebBidBookingService $service)
    {
        $user = $request->user('api');
        $v = Validator::make($request->all(), $this->rules());
        if ($v->fails()) return $this->failedResponse($v->messages()->all()[0]);
        $data = $v->validated();
        $data['photos'] = $this->uploadPhotos($request);
        $booking = $service->create($data, $user);
        return $this->successResponse('Request created', $this->bookingPayload($booking->fresh()));
    }

    public function show(Request $request, $id)
    {
        $booking = $this->owned($request, $id);
        return $this->successResponse('OK', $this->bookingPayload($booking, true));
    }

    public function update(Request $request, WebBidBookingService $service, $id)
    {
        $booking = $this->owned($request, $id);
        if ((int)$booking->booking_status !== ProviderJobStatus::REQUESTED || !empty($booking->driver_id)) return $this->failedResponse('Request can only be edited before acceptance.');
        $v = Validator::make($request->all(), $this->rules());
        if ($v->fails()) return $this->failedResponse($v->messages()->all()[0]);
        $data = $v->validated();
        $photos = $this->uploadPhotos($request);
        if (!empty($photos)) $data['photos'] = $photos;
        $booking = $service->update($booking, $data);
        return $this->successResponse('Request updated', $this->bookingPayload($booking));
    }

    public function cancel(Request $request, WebBidBookingService $service, $id)
    {
        $booking = $this->owned($request, $id);
        $booking = $service->cancel($booking);
        return $this->successResponse('Request cancelled', $this->bookingPayload($booking));
    }

    public function confirm(Request $request, ProviderJobLifecycleService $jobs, $id)
    {
        $booking = $this->owned($request, $id);
        try {
            $booking = $jobs->confirmCompletion($booking, (int) $request->user('api')->id);
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Job could not be confirmed.');
        }

        return $this->successResponse('Job confirmed', $this->bookingPayload($booking->fresh(), true));
    }

    public function bids(Request $request, $id)
    {
        $booking = $this->owned($request, $id);
        $bids = BookingRequestDriver::with('Driver')->where('booking_id',$booking->id)->orderByDesc('id')->get()->map(fn($bid)=>[
            'id'=>$bid->id,
            'amount'=>$bid->bid_amount,
            'currency'=>$bid->bid_currency ?: 'ZMW',
            'note'=>$bid->bid_note,
            'sent_at'=>optional($bid->bid_sent_at ?: $bid->created_at)->toDateTimeString(),
            'status'=>$bid->request_status,
            'driver'=>$bid->Driver ? [
                'id'=>$bid->Driver->id,
                'name'=>trim(($bid->Driver->first_name??'').' '.($bid->Driver->last_name??'')),
                'rating'=>$bid->Driver->rating,
                'verified'=>(int)($bid->Driver->driver_admin_status??0)===1,
                'badge'=>$bid->Driver->provider_verified_badge ?? null,
            ]:null,
        ]);
        return $this->successResponse('OK', $bids);
    }

    public function chooseBid(Request $request, WebBidBookingService $service, $id, $bidId)
    {
        $booking = $this->owned($request, $id);
        $bid = BookingRequestDriver::where('booking_id',$booking->id)->find($bidId);
        if (!$bid) return $this->failedResponse('Bid not found');
        try {
            $booking = $service->chooseBid($booking, $bid);
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Provider could not be selected.');
        }
        return $this->successResponse('Provider selected', $this->bookingPayload($booking, true));
    }

    private function owned(Request $request, $id): Booking
    {
        $q = Booking::where('id',$id)->where('user_id',$request->user('api')->id);
        if (Schema::hasColumn('bookings','dispatch_mode')) $q->where('dispatch_mode','web_bid');
        return $q->firstOrFail();
    }

    private function customerStatusLabel(int $status, bool $pending): string
    {
        if ($pending) return 'Awaiting your confirmation';

        return [
            ProviderJobStatus::REQUESTED => 'Waiting for bids',
            ProviderJobStatus::ACCEPTED => 'Provider accepted',
            ProviderJobStatus::ARRIVED => 'Provider has arrived',
            ProviderJobStatus::STARTED => 'Job in progress',
            ProviderJobStatus::COMPLETED => 'Completed',
            ProviderJobStatus::USER_CANCELLED => 'Cancelled',
            ProviderJobStatus::DRIVER_CANCELLED => 'Cancelled by provider',
            ProviderJobStatus::ADMIN_CANCELLED => 'Cancelled by support',
            ProviderJobStatus::EXPIRED => 'Expired',
            ProviderJobStatus::AUTO_EXPIRED => 'Expired',
        ][$status] ?? ucwords(str_replace('_', ' ', ProviderJobStatus::legacyToProvider($status)));
    }

    private function dateString($value): ?string
    {
        if (empty($value)) return null;
        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    private function rules(): array
    {
        return [
            'segment_id'=>'nullable|integer','service_type_id'=>'nullable|integer','vehicle_type_id'=>'nullable|integer','country_area_id'=>'nullable|integer',
            'category'=>'nullable|string|max:120','description'=>'nullable|string|max:2000','pickup_location'=>'nullable|string|max:255','pickup_latitude'=>'nullable|numeric','pickup_longitude'=>'nullable|numeric',
            'drop_location'=>'nullable|string|max:255','drop_latitude'=>'nullable|numeric','drop_longitude'=>'nullable|numeric','later_booking_date'=>'nullable|date','later_booking_time'=>'nullable|string|max:50',
            'budget'=>'nullable|numeric|min:0','urgency'=>'nullable|string|max:50','photos.*'=>'nullable|image|max:5120'
        ];
    }

    private function uploadPhotos(Request $request): array
    {
        $paths=[]; foreach ((array)$request->file('photos', []) as $file){ if($file){ $u=$this->uploadImage($file,'booking',$request->user('api')->merchant_id ?? null,'single'); if($u) $paths[]=$u; } } return array_values(array_filter($paths));
    }

    private function bookingPayload(Booking $b, bool $withBids=false): array
    {
        $meta = [];
        if (Schema::hasColumn('bookings','additional_information')) {
            $raw = $b->additional_information; $raw = is_array($raw)?$raw:(json_decode((string)$raw,true) ?: []); $meta = $raw['web_request'] ?? [];
        }
        $status = (int) $b->booking_status;
        $pending = Schema::hasColumn('bookings', 'provider_substatus')
            && Schema::hasColumn('bookings', 'customer_confirmed_at')
            && (string) ($b->provider_substatus ?? '') === ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION
            && empty($b->customer_confirmed_at)
            && $status === ProviderJobStatus::STARTED;
        $payload = [
            'id'=>$b->id,'status'=>$status,
            'status_key'=>ProviderJobStatus::legacyToProvider($status),
            'status_label'=>$this->customerStatusLabel($status, $pending),
            'pickup_location'=>$b->pickup_location,'drop_location'=>$b->drop_location,'description'=>$b->additional_notes,
            'budget'=>$b->estimate_bill,'later_booking_date'=>$b->later_booking_date,'later_booking_time'=>$b->later_booking_time,
            'driver_id'=>$b->driver_id,'meta'=>$meta,'created_at'=>optional($b->created_at)->toDateTimeString(),
            'is_awaiting_confirmation'=>$pending,
            'can_confirm'=>$pending,
            'customer_confirmed_at'=>$this->dateString($b->customer_confirmed_at ?? null),
            'auto_confirm_at'=>$this->dateString($b->auto_confirm_at ?? null),
            'dispute_status'=>$b->dispute_status ?? null,
        ];
        if ($withBids) {
            $payload['bids'] = BookingRequestDriver::with('Driver')->where('booking_id',$b->id)->orderByDesc('id')->get()->map(fn($bid)=>[
                'id'=>$bid->id,'amount'=>$bid->bid_amount,'currency'=>$bid->bid_currency?:'ZMW','note'=>$bid->bid_note,'sent_at'=>optional($bid->bid_sent_at?:$bid->created_at)->toDateTimeString(),
                'driver'=>$bid->Driver?['id'=>$bid->Driver->id,'name'=>trim(($bid->Driver->first_name??'').' '.($bid->Driver->last_name??'')),'rating'=>$bid->Driver->rating,'verified'=>(int)($bid->Driver->driver_admin_status??0)===1,'badge'=>$bid->Driver->provider_verified_badge??null]:null,
            ])->values();
        }
        return $payload;
    }
}
