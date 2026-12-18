<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Services\Web\WebEngagementService;
use App\Traits\ApiResponseTrait;
use App\Traits\ImageTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebEngagementController extends Controller
{
    use ApiResponseTrait, ImageTrait;

    public function __construct(private WebEngagementService $engagements)
    {
    }

    public function index(Request $request)
    {
        return $this->successResponse('OK', $this->engagements->listForUser($request->user('api')));
    }

    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules());
        if ($validator->fails()) {
            return $this->failedResponse($validator->messages()->all()[0]);
        }

        $data = $validator->validated();
        $data['photos'] = $this->uploadPhotos($request);

        try {
            $booking = $this->engagements->create($data, $request->user('api'));
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Engagement could not be created.');
        }

        return $this->successResponse('Engagement created', $this->engagements->payload($booking->fresh(), true));
    }

    public function show(Request $request, int $id)
    {
        $booking = $this->engagements->owned($request->user('api'), $id);
        if (!$booking) {
            return $this->failedResponse('Engagement not found.');
        }

        return $this->successResponse('OK', $this->engagements->payload($booking, true));
    }

    public function contact(Request $request, int $id)
    {
        $booking = $this->engagements->owned($request->user('api'), $id);
        if (!$booking) {
            return $this->failedResponse('Engagement not found.');
        }

        try {
            $contact = $this->engagements->contactReveal($booking, $request->user('api'));
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Contact could not be revealed.');
        }

        return $this->successResponse('Contact revealed', $contact);
    }

    public function cancel(Request $request, int $id)
    {
        $booking = $this->engagements->owned($request->user('api'), $id);
        if (!$booking) {
            return $this->failedResponse('Engagement not found.');
        }

        try {
            $booking = $this->engagements->cancel($booking, $request->user('api'));
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Engagement could not be cancelled.');
        }

        return $this->successResponse('Engagement cancelled', $this->engagements->payload($booking->fresh()));
    }

    public function confirm(Request $request, int $id)
    {
        $booking = $this->engagements->owned($request->user('api'), $id);
        if (!$booking) {
            return $this->failedResponse('Engagement not found.');
        }

        try {
            $booking = $this->engagements->confirm($booking, $request->user('api'));
        } catch (ValidationException $e) {
            return $this->failedResponse(collect($e->errors())->flatten()->first() ?: 'Completion could not be confirmed.');
        }

        return $this->successResponse('Completion confirmed', $this->engagements->payload($booking->fresh(), true));
    }

    public function notifications(Request $request)
    {
        $user = $request->user('api');

        return $this->successResponse('OK', [
            'items' => $this->engagements->notifications($user),
            'unread' => $this->engagements->unreadNotifications($user),
        ]);
    }

    public function markNotificationRead(Request $request, int $id)
    {
        $this->engagements->markNotificationRead($request->user('api'), $id);

        return $this->successResponse('Notification marked as read');
    }

    private function rules(): array
    {
        return [
            'provider_id' => 'required|integer',
            'service_offering_id' => 'nullable|integer',
            'service_type_id' => 'nullable|integer',
            'segment_id' => 'nullable|integer',
            'country_area_id' => 'nullable|integer',
            'description' => 'required|string|max:2000',
            'job_location' => 'nullable|string|max:255',
            'job_latitude' => 'nullable|numeric|between:-90,90',
            'job_longitude' => 'nullable|numeric|between:-180,180',
            'later_booking_date' => 'nullable|date|date_format:Y-m-d',
            'later_booking_time' => 'nullable|string|max:50',
            'shortlist' => 'nullable|array|max:20',
            'shortlist.*' => 'integer',
            'photos.*' => 'nullable|image|max:5120',
        ];
    }

    private function uploadPhotos(Request $request): array
    {
        $paths = [];
        foreach ((array) $request->file('photos', []) as $file) {
            if (!$file) {
                continue;
            }
            $path = $this->uploadImage($file, 'booking', $request->user('api')->merchant_id ?? null, 'single');
            if ($path) {
                $paths[] = $path;
            }
        }

        return array_values(array_filter($paths));
    }
}
