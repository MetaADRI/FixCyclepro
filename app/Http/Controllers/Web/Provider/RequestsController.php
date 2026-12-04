<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderBidService;
use App\Services\Provider\ProviderRequestFeedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RequestsController extends Controller
{
    public function __construct(
        private ProviderRequestFeedService $feed,
        private ProviderBidService $bids
    ) {
    }

    public function index()
    {
        $driver = Auth::guard('provider')->user();
        $requests = $this->feed->feed($driver);
        $canReceive = (bool) ($driver->provider_can_receive_requests ?? false);

        return view('web.provider.requests.index', compact('driver', 'requests', 'canReceive'));
    }

    public function feed(Request $request)
    {
        $driver = Auth::guard('provider')->user();

        return response()->json([
            'requests' => $this->feed->feed($driver),
            'can_receive' => (bool) ($driver->provider_can_receive_requests ?? false),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function show($id)
    {
        $driver = Auth::guard('provider')->user();
        $booking = $this->feed->find($driver, (int) $id);
        abort_unless($booking, 404);

        $request = $this->feed->payload($booking, $driver);
        $bid = $this->bids->existing($driver, (int) $booking->id);

        return view('web.provider.requests.show', compact('driver', 'request', 'bid'));
    }

    public function submitBid(Request $request, $id)
    {
        $driver = Auth::guard('provider')->user();
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->bids->submit($driver, (int) $id, $data);
        } catch (ValidationException $e) {
            return redirect()->route('provider.requests.index')->withErrors($e->errors());
        }

        return redirect()
            ->route('provider.requests.show', $id)
            ->with('status', 'Bid sent. The customer will review your offer.');
    }
}
