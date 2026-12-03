<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderRequestFeedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequestsController extends Controller
{
    public function __construct(private ProviderRequestFeedService $feed)
    {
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

        return view('web.provider.requests.show', compact('driver', 'request'));
    }
}
