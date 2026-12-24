<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Segment;
use App\Models\ServiceType;
use App\Services\Provider\ProviderDashboardService;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Provider\ProviderPresenceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private ProviderJobLifecycleService $jobs,
        private ProviderPresenceService $presence,
        private ProviderDashboardService $dashboard
    ) {
    }

    public function index()
    {
        $driver = Auth::guard('provider')->user();
        $this->presence->expireIfStale($driver);
        $driver->refresh();
        $status = $driver->provider_onboarding_status ?: 'draft';
        $completeness = (int) ($driver->provider_profile_completeness ?? 0);
        $canReceive = (bool) ($driver->provider_can_receive_requests ?? false);
        if (in_array($status, ['draft','pending','submitted'], true) && $completeness < 100) {
            return redirect()->route('provider.onboarding.index');
        }
        $jobCounts = $this->jobs->counts($driver);
        $topRequestedServices = $this->topRequestedServices($driver);
        $isActiveNow = (bool) ($driver->is_active_now ?? false);
        $shareLiveLocation = (bool) ($driver->share_live_location ?? false);
        $lastSeenAt = $driver->last_seen_at ?? null;
        $dashboard = $this->dashboard->build($driver);
        $area = app(\App\Services\Provider\ServiceAreaService::class)->enabledAreas()->first();
        $mapBounds = ($area && $area->min_lat !== null && $area->max_lat !== null && $area->min_lng !== null && $area->max_lng !== null)
            ? [[(float)$area->min_lat, (float)$area->min_lng], [(float)$area->max_lat, (float)$area->max_lng]]
            : [[-15.65, 28.05], [-15.20, 28.55]];
        $effective = $this->presence->effectiveLocation($driver);
        $mapLat = $effective['lat'] ?? -15.4167;
        $mapLng = $effective['lng'] ?? 28.2833;
        return view('web.provider.dashboard.index', compact('driver','status','completeness','canReceive','jobCounts','topRequestedServices','isActiveNow','shareLiveLocation','lastSeenAt','dashboard','mapBounds','mapLat','mapLng'));
    }

    private function topRequestedServices($driver): array
    {
        $merchantId = $driver->merchant_id ?? null;

        $query = Booking::query()
            ->select('segment_id', 'service_type_id', DB::raw('COUNT(*) as total_requests'))
            ->whereNotNull('segment_id');

        if (!empty($merchantId)) {
            $query->where('merchant_id', $merchantId);
        }

        $rows = $query
            ->groupBy('segment_id', 'service_type_id')
            ->orderByDesc('total_requests')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $segmentIds = $rows->pluck('segment_id')->filter()->unique()->values()->all();
        $serviceTypeIds = $rows->pluck('service_type_id')->filter()->unique()->values()->all();

        $segments = Segment::query()
            ->whereIn('id', $segmentIds)
            ->get()
            ->keyBy('id');

        $serviceTypes = empty($serviceTypeIds)
            ? collect()
            : ServiceType::query()->whereIn('id', $serviceTypeIds)->get()->keyBy('id');

        return $rows->map(function ($row) use ($segments, $serviceTypes, $merchantId) {
            $segment = $segments->get($row->segment_id);
            $serviceType = $row->service_type_id ? $serviceTypes->get($row->service_type_id) : null;

            $segmentName = $segment ? ($segment->Name($merchantId) ?: ('Service #'.$row->segment_id)) : 'Unknown service';
            $serviceTypeName = $serviceType ? ($serviceType->ServiceName($merchantId) ?: null) : null;

            return [
                'name' => $serviceTypeName ?: $segmentName,
                'category' => $serviceTypeName ? $segmentName : null,
                'total_requests' => (int) $row->total_requests,
            ];
        })->values()->all();
    }
}
