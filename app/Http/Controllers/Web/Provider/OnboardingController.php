<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderOnboardingService;
use App\Traits\ImageTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OnboardingController extends Controller
{
    use ImageTrait;

    public function index(ProviderOnboardingService $service)
    {
        $driver = Auth::guard('provider')->user();
        $draft = $service->getOrCreateDraft($driver);
        $payload = array_replace_recursive($service->defaultPayload($driver), $draft->payload_json ?: []);
        $steps = $service->stepsFor($driver, $payload);
        $step = request('step', $draft->current_step ?: 'basic_profile');
        if (!in_array($step, $steps, true)) $step = $steps[0];
        $segments = $service->availableSegments($driver);
        $selectedSegmentIds = array_filter((array) data_get($payload, 'services.segment_ids', []));
        $serviceTypes = $service->availableServiceTypes($driver, $selectedSegmentIds);
        $completeness = $service->calculateCompleteness($driver, $payload, $steps);
        $missing = $service->missingRequirements($driver, $payload, $steps);
        $area = app(\App\Services\Provider\ServiceAreaService::class)->enabledAreas()->first();
        $mapBounds = ($area && $area->min_lat !== null && $area->max_lat !== null && $area->min_lng !== null && $area->max_lng !== null)
            ? [[(float)$area->min_lat, (float)$area->min_lng], [(float)$area->max_lat, (float)$area->max_lng]]
            : [[-15.65, 28.05], [-15.20, 28.55]];
        return view('web.provider.onboarding.index', compact('driver','draft','payload','steps','step','segments','serviceTypes','completeness','missing','mapBounds'));
    }

    public function save(Request $request, ProviderOnboardingService $service)
    {
        $driver = Auth::guard('provider')->user();
        $step = $request->input('step', 'basic_profile');
        $draft = $service->getOrCreateDraft($driver);
        $payload = array_replace_recursive($service->defaultPayload($driver), $draft->payload_json ?: []);
        $steps = $service->stepsFor($driver, $payload);
        if (!in_array($step, $steps, true)) {
            return redirect()->route('provider.onboarding.index', ['step' => $steps[0]]);
        }

        $data = $this->validateStep($request, $step);
        if ($step === 'location') {
            $areas = app(\App\Services\Provider\ServiceAreaService::class);
            $lat = isset($data['provider_service_lat']) ? (float) $data['provider_service_lat'] : null;
            $lng = isset($data['provider_service_lng']) ? (float) $data['provider_service_lng'] : null;
            if (!$areas->canParticipateAt($lat, $lng)) {
                return redirect()->route('provider.onboarding.index', ['step' => 'location'])
                    ->withErrors(['location' => $areas->notInAreaMessage()])
                    ->withInput();
            }
        }
        $data = $this->handleUploads($request, $driver, $step, $data);

        // Merge with existing step payload so partial saves are preserved.
        $existing = (array) data_get($payload, $step, []);
        $data = array_merge($existing, $data);
        $draft = $service->saveStep($driver, $step, $data);

        $nextPayload = array_replace_recursive($payload, [$step => $data]);
        $nextSteps = $service->stepsFor($driver, $nextPayload);
        $idx = array_search($step, $nextSteps, true);
        $next = $nextSteps[min(($idx === false ? 0 : $idx + 1), count($nextSteps) - 1)];
        if ($request->input('action') === 'stay') $next = $step;
        return redirect()->route('provider.onboarding.index', ['step' => $next])->with('status', 'Onboarding progress saved.');
    }

    public function submit(Request $request, ProviderOnboardingService $service)
    {
        $driver = Auth::guard('provider')->user();
        try {
            $service->submit($driver);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('provider.onboarding.index', ['step' => 'review'])->withErrors(['onboarding' => $e->getMessage()]);
        }
        return redirect()->route('provider.dashboard')->with('status', 'Onboarding submitted. Your profile is under review or ready for provider web access where applicable.');
    }

    private function validateStep(Request $request, string $step): array
    {
        if ($step === 'basic_profile') {
            return $request->validate([
                'first_name' => ['required','string','max:100'],
                'last_name' => ['nullable','string','max:100'],
                'email' => ['nullable','email','max:191'],
                'phoneNumber' => ['nullable','string','max:30'],
                'provider_bio' => ['nullable','string','max:2000'],
                'provider_headline' => ['nullable','string','max:191'],
                'years_experience' => ['nullable','integer','min:0','max:60'],
                'provider_skills' => ['nullable','string','max:1000'],
                'languages_known' => ['nullable','string','max:500'],
                'profile_image' => ['nullable','image','max:5120'],
                'provider_type' => ['nullable','string','in:individual,business'],
                'provider_business_name' => ['nullable','string','max:191'],
                'provider_credentials_notes' => ['nullable','string','max:1000'],
                'provider_credentials_file' => ['nullable','file','max:10240'],
                'provider_work_types' => ['nullable','array'],
                'provider_work_types.*' => ['string','in:piecework,part_time,full_time,freelance,contract'],
                'provider_rate_type' => ['nullable','string','in:per_hour,per_job,per_day,per_week,per_month,per_quarter,per_year'],
                'provider_rate_amount' => ['nullable','numeric','min:0','max:99999999'],
            ]);
            $data['provider_work_types'] = array_values(array_unique(array_filter((array) ($data['provider_work_types'] ?? []))));
            return $data;
        }
        if ($step === 'services') {
            $data = $request->validate([
                'segment_ids' => ['required','array','min:1'],
                'segment_ids.*' => ['integer'],
                'service_type_ids' => ['nullable','array'],
                'service_type_ids.*' => ['integer'],
                'service_rates' => ['nullable','array'],
                'service_rates.*.pricing_unit' => ['nullable','string','in:per_job,per_hour,per_day,per_km,per_week,per_month,per_quarter,per_year'],
                'service_rates.*.price_from' => ['nullable','numeric','min:0'],
                'service_rates.*.price_to' => ['nullable','numeric','min:0'],
                'service_rates.*.description' => ['nullable','string','max:500'],
                'custom_service_name' => ['nullable','string','max:191'],
                'custom_service_description' => ['nullable','string','max:2000'],
                'custom_pricing_unit' => ['nullable','string','in:per_job,per_hour,per_day,per_km,per_week,per_month,per_quarter,per_year'],
                'custom_price_from' => ['nullable','numeric','min:0'],
                'custom_price_to' => ['nullable','numeric','min:0'],
            ]);
            $data['segment_ids'] = array_values(array_unique(array_map('intval', $data['segment_ids'])));
            $data['service_type_ids'] = array_values(array_unique(array_map('intval', $data['service_type_ids'] ?? [])));
            $rates = [];
            foreach ((array) ($data['service_rates'] ?? []) as $id => $rate) {
                $id = (int) $id;
                if ($id <= 0) continue;
                $rates[$id] = [
                    'pricing_unit' => $rate['pricing_unit'] ?? 'per_job',
                    'price_from' => $rate['price_from'] ?? null,
                    'price_to' => $rate['price_to'] ?? null,
                    'description' => $rate['description'] ?? null,
                ];
            }
            $data['service_rates'] = $rates;
            return $data;
        }
        if ($step === 'location') {
            return $request->validate([
                'provider_service_lat' => ['required','numeric','between:-90,90'],
                'provider_service_lng' => ['required','numeric','between:-180,180'],
                'provider_service_radius_km' => ['required','numeric','min:1','max:100'],
                'country_area_id' => ['nullable','integer'],
            ]);
        }
        if ($step === 'availability') {
            $availability = $request->input('availability', []);
            if (!is_array($availability)) $availability = [];
            $clean = [];
            foreach (['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $day) {
                $d = (array) ($availability[$day] ?? []);
                $clean[$day] = [
                    'enabled' => !empty($d['enabled']),
                    'start' => preg_match('/^\d{2}:\d{2}$/', (string) ($d['start'] ?? '')) ? $d['start'] : '08:00',
                    'end' => preg_match('/^\d{2}:\d{2}$/', (string) ($d['end'] ?? '')) ? $d['end'] : '17:00',
                ];
            }
            return $clean;
        }
        if ($step === 'vehicle_docs') {
            return $request->validate([
                'vehicle_make' => ['nullable','string','max:100'],
                'vehicle_model' => ['nullable','string','max:100'],
                'vehicle_number' => ['required','string','max:100'],
                'vehicle_color' => ['nullable','string','max:50'],
                'vehicle_document' => ['nullable','file','max:10240'],
            ]);
        }
        return [];
    }

    private function handleUploads(Request $request, $driver, string $step, array $data): array
    {
        if ($step === 'basic_profile' && $request->hasFile('profile_image')) {
            $image = $this->uploadImage('profile_image', 'driver', $driver->merchant_id);
            if ($image) {
                $data['profile_image'] = $image;
                $driver->profile_image = $image;
                $driver->save();
            }
            unset($data['profile_image_file']);
        }
        if ($step === 'basic_profile' && $request->hasFile('provider_credentials_file')) {
            $path = $request->file('provider_credentials_file')->store('provider_credentials/' . $driver->merchant_id, 'public');
            $data['provider_credentials_file'] = $path;
        }
        if ($step === 'vehicle_docs' && $request->hasFile('vehicle_document')) {
            $doc = $this->uploadImage('vehicle_document', 'vehicle_document', $driver->merchant_id);
            if ($doc) $data['vehicle_document_file'] = $doc;
        }
        return $data;
    }
}
