<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Provider\ProviderRatingService;
use App\Services\Web\WebEngagementNotificationService;
use App\Services\Web\WebEngagementService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EngagementController extends Controller
{
    public function __construct(
        private ProviderJobLifecycleService $jobs,
        private WebEngagementNotificationService $notifications,
        private WebEngagementService $engagements,
        private ProviderRatingService $ratings
    ) {
    }

    public function index(Request $request)
    {
        $provider = $this->provider($request);
        $tab = $request->query('tab') === 'past' ? 'past' : 'active';
        $items = $this->jobs->listForProvider($provider, $tab)
            ->map(fn ($booking) => $this->jobs->payload($booking))
            ->filter(fn ($item) => !empty($item['is_direct_engagement']))
            ->values()
            ->all();

        return view('web.provider.engagements.index', [
            'provider' => $provider,
            'tab' => $tab,
            'engagements' => $items,
            'notifications' => $this->notifications->providerNotifications($provider),
            'unread' => $this->notifications->unreadProviderCount($provider),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking || !$this->isDirect($booking), 404);

        return view('web.provider.engagements.show', [
            'provider' => $provider,
            'engagement' => $this->jobs->payload($booking->fresh()),
        ]);
    }

    public function respond(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking || !$this->isDirect($booking), 404);

        $data = $request->validate([
            'action' => 'required|in:accept,decline',
            'note' => 'nullable|string|max:255',
            'eta_minutes' => 'required_if:action,accept|nullable|integer|min:1|max:' . max(1, (int) config('web.engagement_eta_max_minutes', 240)),
        ]);

        try {
            $booking = $this->jobs->transition(
                $provider,
                $booking,
                $data['action'],
                $data['note'] ?? null,
                ['eta_minutes' => $data['eta_minutes'] ?? null]
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $message = $data['action'] === 'accept'
            ? 'Engagement accepted. The customer has your ETA.'
            : 'Engagement declined. The customer has been notified.';

        return redirect()->route('provider.engagements.show', $booking->id)->with('status', $message);
    }

    public function status(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking || !$this->isDirect($booking), 404);

        $data = $request->validate([
            'action' => 'required|in:on_the_way,arrived,started,completed',
            'note' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
        ]);

        try {
            $booking = $this->jobs->transition(
                $provider,
                $booking,
                $data['action'],
                $data['note'] ?? null,
                array_filter([
                    'lat' => $data['lat'] ?? null,
                    'lng' => $data['lng'] ?? null,
                    'accuracy' => $data['accuracy'] ?? null,
                ], fn ($value) => $value !== null)
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $message = match ($data['action']) {
            'on_the_way' => 'Customer notified that you are on the way.',
            'arrived' => 'Arrival recorded and customer notified.',
            'started' => 'Job marked as in progress.',
            'completed' => 'Job marked complete. Waiting for customer confirmation.',
        };

        return redirect()->route('provider.engagements.show', $booking->id)->with('status', $message);
    }

    public function replyReview(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking || !$this->isDirect($booking), 404);

        $data = $request->validate([
            'reply' => 'required|string|max:1200',
        ]);

        try {
            $this->ratings->reply($booking, $provider, $data['reply']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('provider.engagements.show', $booking->id)->with('status', 'Your reply was published.');
    }

    public function markNotificationRead(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $this->notifications->markProviderRead($provider, $id);

        return redirect()->route('provider.engagements.index');
    }

    public function suggestions(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking || !$this->isDirect($booking), 404);

        $customer = User::find($booking->user_id);
        if (!$customer) {
            return response()->json(['ok' => true, 'data' => []]);
        }

        return response()->json([
            'ok' => true,
            'data' => $this->engagements->suggestions($customer, $this->engagements->shortlistFor($booking), (int) $provider->id),
        ]);
    }

    private function isDirect($booking): bool
    {
        return $booking->getAttribute('dispatch_mode') === 'direct_engage';
    }

    private function provider(Request $request): Driver
    {
        $provider = $request->user('provider');
        abort_if(!$provider || (int) $provider->driver_delete === 1, 403);

        return $provider;
    }
}
