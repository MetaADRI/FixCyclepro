<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Services\Provider\ProviderJobLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class JobsController extends Controller
{
    public function __construct(private ProviderJobLifecycleService $jobs)
    {
    }

    public function index(Request $request)
    {
        $provider = $this->provider($request);
        $tab = $request->query('tab') === 'past' ? 'past' : 'active';
        $jobs = $this->jobs->listForProvider($provider, $tab)
            ->map(fn ($booking) => $this->jobs->payload($booking))
            ->all();

        return view('web.provider.jobs.index', [
            'provider' => $provider,
            'tab' => $tab,
            'jobs' => $jobs,
            'counts' => $this->jobs->counts($provider),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking, 404);

        return view('web.provider.jobs.show', [
            'provider' => $provider,
            'job' => $this->jobs->payload($booking),
        ]);
    }

    public function status(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking, 404);

        $data = $request->validate([
            'action' => 'required|in:arrived,started,completed',
            'note' => 'nullable|string|max:255',
        ]);

        try {
            $this->jobs->transition($provider, $booking, $data['action'], $data['note'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $message = match ($data['action']) {
            'arrived' => 'Customer notified that you have arrived.',
            'started' => 'Job marked as in progress.',
            'completed' => 'Job marked complete. Waiting for customer confirmation.',
        };

        return redirect()->route('provider.jobs.show', $booking->id)->with('status', $message);
    }

    public function cancel(Request $request, int $id)
    {
        $provider = $this->provider($request);
        $booking = $this->jobs->findForProvider($provider, $id);
        abort_if(!$booking, 404);

        $data = $request->validate([
            'note' => 'nullable|string|max:255',
        ]);

        try {
            $this->jobs->cancel($provider, $booking, $data['note'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('provider.jobs.index', ['tab' => 'past'])
            ->with('status', 'Job cancelled.');
    }

    private function provider(Request $request): Driver
    {
        $provider = $request->user('provider');
        abort_if(!$provider || (int) $provider->driver_delete === 1, 403);

        return $provider;
    }
}
