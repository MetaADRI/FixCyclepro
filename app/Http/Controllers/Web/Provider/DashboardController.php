<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderJobLifecycleService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(private ProviderJobLifecycleService $jobs)
    {
    }

    public function index()
    {
        $driver = Auth::guard('provider')->user();
        $status = $driver->provider_onboarding_status ?: 'draft';
        $completeness = (int) ($driver->provider_profile_completeness ?? 0);
        $canReceive = (bool) ($driver->provider_can_receive_requests ?? false);
        if (in_array($status, ['draft','pending','submitted'], true) && $completeness < 100) {
            return redirect()->route('provider.onboarding.index');
        }
        $jobCounts = $this->jobs->counts($driver);
        return view('web.provider.dashboard.index', compact('driver','status','completeness','canReceive','jobCounts'));
    }
}
