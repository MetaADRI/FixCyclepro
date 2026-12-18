<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Provider\ProviderNoShowReport;
use App\Models\Provider\ProviderPenalty;
use App\Services\Provider\ProviderReliabilityService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProviderReliabilityController extends Controller
{
    public function __construct(private ProviderReliabilityService $reliability)
    {
    }

    public function index(Request $request)
    {
        $provider = $this->provider($request);

        return view('web.provider.reliability', [
            'provider' => $provider,
            'cases' => $this->reliability->providerCases($provider),
        ]);
    }

    public function respond(Request $request, int $id)
    {
        $provider = $this->provider($request);
        if (!class_exists(ProviderNoShowReport::class)) {
            return back()->withErrors(['response' => 'No-show reporting is not available.']);
        }

        $report = ProviderNoShowReport::where('id', $id)->where('driver_id', $provider->id)->first();
        if (!$report) {
            abort(404);
        }

        $data = $request->validate([
            'type' => 'required|in:reason,dispute',
            'reason' => 'required_if:type,reason|nullable|string|max:2000',
        ]);

        try {
            $this->reliability->respondToReport($provider, $report, $data['type'], $data['reason'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('provider.reliability.index')->with('status', 'Your response was submitted.');
    }

    public function appeal(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $penalty = ProviderPenalty::where('id', $id)->where('driver_id', $provider->id)->first();
        if (!$penalty) {
            abort(404);
        }

        $data = $request->validate([
            'appeal_note' => 'required|string|min:5|max:2000',
        ]);

        try {
            $this->reliability->appealPenalty($penalty, $provider, $data['appeal_note']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('provider.reliability.index')->with('status', 'Your appeal was submitted.');
    }

    private function provider(Request $request): Driver
    {
        $provider = $request->user('provider');
        abort_if(!$provider || (int) $provider->driver_delete === 1, 403);

        return $provider;
    }
}
