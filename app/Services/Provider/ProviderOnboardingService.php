<?php

namespace App\Services\Provider;

use App\Models\Driver;
use App\Models\DriverVehicle;
use App\Models\ProviderCustomServiceRequest;
use App\Models\ProviderOnboardingDraft;
use App\Models\ProviderServiceOffering;
use App\Models\Segment;
use App\Models\ServiceType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProviderOnboardingService
{
    public const STEPS = ['basic_profile', 'services', 'location', 'availability', 'vehicle_docs', 'review'];

    public function getOrCreateDraft(Driver $driver): ProviderOnboardingDraft
    {
        return ProviderOnboardingDraft::firstOrCreate(
            ['driver_id' => $driver->id],
            [
                'current_step' => 'basic_profile',
                'payload_json' => $this->defaultPayload($driver),
                'completeness_percent' => (int) ($driver->provider_profile_completeness ?? 0),
                'last_saved_at' => now(),
            ]
        );
    }

    public function defaultPayload(Driver $driver): array
    {
        return [
            'basic_profile' => [
                'first_name' => $driver->first_name,
                'last_name' => $driver->last_name,
                'email' => $driver->email,
                'phoneNumber' => $driver->phoneNumber,
                'provider_bio' => $driver->provider_bio,
                'profile_image' => $driver->profile_image,
            ],
            'services' => [
                'segment_ids' => $driver->Segment()->pluck('segments.id')->map(fn ($id) => (int) $id)->all(),
                'service_type_ids' => $driver->ServiceType()->pluck('service_types.id')->map(fn ($id) => (int) $id)->all(),
                'custom_service_name' => null,
                'custom_service_description' => null,
            ],
            'location' => [
                'provider_service_lat' => $driver->provider_service_lat,
                'provider_service_lng' => $driver->provider_service_lng,
                'provider_service_radius_km' => $driver->provider_service_radius_km ?: 20,
                'country_area_id' => $driver->country_area_id,
            ],
            'availability' => $driver->provider_availability_json ?: $this->defaultAvailability(),
            'vehicle_docs' => [
                'vehicle_make' => null,
                'vehicle_model' => null,
                'vehicle_number' => null,
                'vehicle_color' => null,
            ],
        ];
    }

    public function defaultAvailability(): array
    {
        $days = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
        $out = [];
        foreach ($days as $day) {
            $out[$day] = ['enabled' => in_array($day, ['monday','tuesday','wednesday','thursday','friday'], true), 'start' => '08:00', 'end' => '17:00'];
        }
        return $out;
    }

    public function stepsFor(Driver $driver, array $payload): array
    {
        $steps = ['basic_profile', 'services', 'location', 'availability'];
        if ($this->requiresVehicle($driver, $payload)) {
            $steps[] = 'vehicle_docs';
        }
        $steps[] = 'review';
        return $steps;
    }

    public function requiresVehicle(Driver $driver, array $payload): bool
    {
        $segmentIds = array_filter((array) data_get($payload, 'services.segment_ids', []));
        if (empty($segmentIds)) {
            $segmentIds = $driver->Segment()->pluck('segments.id')->all();
        }
        if (empty($segmentIds)) return false;
        $segments = Segment::with('SegmentGroup')->whereIn('id', $segmentIds)->get();
        foreach ($segments as $segment) {
            $groupId = (int) ($segment->segment_group_id ?? 0);
            $groupName = strtoupper((string) optional($segment->SegmentGroup)->group_name);
            $sub = (int) ($segment->sub_group_for_app ?? 0);
            $isHandyman = str_contains($groupName, 'HANDYMAN')
                || str_contains($groupName, 'SERVICE')
                || str_contains($groupName, 'PLUMBER')
                || str_contains($groupName, 'SALON')
                || str_contains($groupName, 'ELECTRIC')
                || str_contains($groupName, 'BEAUTY')
                || str_contains($groupName, 'CLEAN')
                || in_array($sub, [2], true);
            $isVehicle = !$isHandyman && (
                str_contains($groupName, 'TAXI')
                || str_contains($groupName, 'DELIVERY')
                || str_contains($groupName, 'TOWING')
                || str_contains($groupName, 'TRANSPORT')
                || str_contains($groupName, 'FOOD')
                || str_contains($groupName, 'GROCERY')
                || str_contains($groupName, 'RIDE')
                || in_array($sub, [1, 3, 4], true)
            );
            if ($isVehicle) {
                return true;
            }
        }
        return false;
    }

    public function mergePayload(ProviderOnboardingDraft $draft, string $step, array $data): array
    {
        $payload = $draft->payload_json ?: [];
        $payload[$step] = array_merge((array) ($payload[$step] ?? []), $data);
        return $payload;
    }

    public function saveStep(Driver $driver, string $step, array $data): ProviderOnboardingDraft
    {
        $draft = $this->getOrCreateDraft($driver);
        $payload = $this->mergePayload($draft, $step, $data);
        $steps = $this->stepsFor($driver, $payload);
        $completeness = $this->calculateCompleteness($driver, $payload, $steps);
        $currentIndex = array_search($step, $steps, true);
        $next = $steps[min(($currentIndex === false ? 0 : $currentIndex + 1), count($steps) - 1)];

        $draft->payload_json = $payload;
        $draft->current_step = $next;
        $draft->completeness_percent = $completeness;
        $draft->last_saved_at = now();
        $draft->save();

        $this->syncDriverProgress($driver, $payload, $completeness, false);
        return $draft->fresh();
    }

    public function submit(Driver $driver): ProviderOnboardingDraft
    {
        $draft = $this->getOrCreateDraft($driver);
        $payload = $draft->payload_json ?: $this->defaultPayload($driver);
        $steps = $this->stepsFor($driver, $payload);
        $completeness = $this->calculateCompleteness($driver, $payload, $steps);
        $missing = $this->missingRequirements($driver, $payload, $steps);
        if (!empty($missing)) {
            throw new \InvalidArgumentException('Onboarding incomplete: ' . implode(', ', $missing));
        }

        DB::transaction(function () use ($driver, $payload, $draft, $completeness) {
            $this->applyPayload($driver, $payload);
            $driver->provider_profile_completeness = $completeness;
            $driver->provider_onboarding_status = 'submitted';
            $driver->provider_can_receive_requests = $this->canReceiveRequests($driver, $payload);
            $driver->save();

            $draft->payload_json = $payload;
            $draft->completeness_percent = $completeness;
            $draft->current_step = 'review';
            $draft->submitted_at = now();
            $draft->last_saved_at = now();
            $draft->save();
        });

        return $draft->fresh();
    }

    public function calculateCompleteness(Driver $driver, array $payload, array $steps): int
    {
        $total = 0; $done = 0;
        $weight = function (bool $ok, int $w = 1) use (&$total, &$done) { $total += $w; if ($ok) $done += $w; };

        $basic = (array) data_get($payload, 'basic_profile', []);
        $weight(!empty($basic['first_name']));
        $weight(!empty($basic['last_name']));
        $weight(!empty($basic['email']) || !empty($basic['phoneNumber']));
        $weight(!empty($basic['provider_bio']), 1);

        $services = array_filter((array) data_get($payload, 'services.segment_ids', []));
        $weight(!empty($services), 2);

        $loc = (array) data_get($payload, 'location', []);
        $weight($this->validLatLng(data_get($loc, 'provider_service_lat'), data_get($loc, 'provider_service_lng')), 2);
        $radius = (float) data_get($loc, 'provider_service_radius_km', 0);
        $weight($radius >= 1 && $radius <= 100);

        $availability = (array) data_get($payload, 'availability', []);
        $hasDay = collect($availability)->contains(fn ($d) => !empty($d['enabled']));
        $weight($hasDay);

        if (in_array('vehicle_docs', $steps, true)) {
            $v = (array) data_get($payload, 'vehicle_docs', []);
            $weight(!empty($v['vehicle_number']));
            $weight(!empty($v['vehicle_make']) || !empty($v['vehicle_model']));
        }

        return $total > 0 ? (int) round(($done / $total) * 100) : 0;
    }

    public function missingRequirements(Driver $driver, array $payload, array $steps): array
    {
        $missing = [];
        $basic = (array) data_get($payload, 'basic_profile', []);
        if (empty($basic['first_name'])) $missing[] = 'first_name';
        if (empty($basic['email']) && empty($basic['phoneNumber'])) $missing[] = 'contact';
        if (empty(array_filter((array) data_get($payload, 'services.segment_ids', [])))) $missing[] = 'services';
        $loc = (array) data_get($payload, 'location', []);
        if (!$this->validLatLng(data_get($loc, 'provider_service_lat'), data_get($loc, 'provider_service_lng'))) $missing[] = 'location';
        $radius = (float) data_get($loc, 'provider_service_radius_km', 0);
        if ($radius < 1 || $radius > 100) $missing[] = 'radius';
        $availability = (array) data_get($payload, 'availability', []);
        $hasDay = collect($availability)->contains(fn ($d) => !empty($d['enabled']));
        if (!$hasDay) $missing[] = 'availability';
        if (in_array('vehicle_docs', $steps, true)) {
            $v = (array) data_get($payload, 'vehicle_docs', []);
            if (empty($v['vehicle_number'])) $missing[] = 'vehicle_number';
        }
        return $missing;
    }

    private function validLatLng($lat, $lng): bool
    {
        if ($lat === null || $lat === '' || $lng === null || $lng === '') return false;
        if (!is_numeric($lat) || !is_numeric($lng)) return false;
        $lat = (float) $lat; $lng = (float) $lng;
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    public function syncDriverProgress(Driver $driver, array $payload, int $completeness, bool $submitted): void
    {
        $basic = (array) data_get($payload, 'basic_profile', []);
        $loc = (array) data_get($payload, 'location', []);
        $driver->first_name = $basic['first_name'] ?? $driver->first_name;
        $driver->last_name = $basic['last_name'] ?? $driver->last_name;
        if (!empty($basic['email'])) $driver->email = $basic['email'];
        if (!empty($basic['phoneNumber'])) $driver->phoneNumber = $basic['phoneNumber'];
        if (array_key_exists('provider_bio', $basic)) $driver->provider_bio = $basic['provider_bio'];
        if (Schema::hasColumn('drivers', 'provider_profile_completeness')) $driver->provider_profile_completeness = $completeness;
        if (Schema::hasColumn('drivers', 'provider_onboarding_status') && !$submitted) {
            $driver->provider_onboarding_status = $completeness >= 100 ? 'ready' : 'draft';
        }
        if ($this->validLatLng(data_get($loc, 'provider_service_lat'), data_get($loc, 'provider_service_lng'))) {
            $driver->provider_service_lat = data_get($loc, 'provider_service_lat');
            $driver->provider_service_lng = data_get($loc, 'provider_service_lng');
            $driver->provider_location_updated_at = now();
        }
        if (isset($loc['provider_service_radius_km'])) $driver->provider_service_radius_km = data_get($loc, 'provider_service_radius_km');
        if (isset($loc['country_area_id']) && $loc['country_area_id']) $driver->country_area_id = $loc['country_area_id'];
        if (Schema::hasColumn('drivers', 'provider_availability_json')) $driver->provider_availability_json = data_get($payload, 'availability');
        $driver->save();
    }

    public function applyPayload(Driver $driver, array $payload): void
    {
        $this->syncDriverProgress($driver, $payload, 100, true);

        $segmentIds = array_values(array_filter((array) data_get($payload, 'services.segment_ids', [])));
        $serviceTypeIds = array_values(array_filter((array) data_get($payload, 'services.service_type_ids', [])));
        if (!empty($segmentIds) && method_exists($driver, 'Segment')) {
            $driver->Segment()->syncWithoutDetaching($segmentIds);
        }
        if (!empty($serviceTypeIds) && method_exists($driver, 'ServiceType')) {
            $sync = [];
            foreach ($serviceTypeIds as $stId) {
                $st = ServiceType::find($stId);
                $sync[$stId] = ['segment_id' => $st ? $st->segment_id : ($segmentIds[0] ?? null)];
            }
            $driver->ServiceType()->syncWithoutDetaching($sync);
        }

        foreach ($serviceTypeIds as $stId) {
            $st = ServiceType::find($stId);
            if (!$st) continue;
            ProviderServiceOffering::updateOrCreate(
                ['driver_id' => $driver->id, 'segment_id' => $st->segment_id, 'service_type_id' => $st->id, 'is_custom' => false],
                ['pricing_mode' => 'quote', 'currency' => 'ZMW', 'is_active' => true, 'approval_status' => 'approved']
            );
        }

        $customName = trim((string) data_get($payload, 'services.custom_service_name'));
        if ($customName !== '') {
            ProviderCustomServiceRequest::firstOrCreate(
                ['driver_id' => $driver->id, 'requested_name' => $customName, 'status' => 'pending'],
                ['segment_id' => $segmentIds[0] ?? null, 'description' => data_get($payload, 'services.custom_service_description')]
            );
        }

        if ($this->requiresVehicle($driver, $payload)) {
            $v = (array) data_get($payload, 'vehicle_docs', []);
            if (!empty($v['vehicle_number'])) {
                $vehicle = DriverVehicle::firstOrNew(['driver_id' => $driver->id, 'vehicle_number' => $v['vehicle_number']]);
                $vehicle->merchant_id = $driver->merchant_id;
                $vehicle->owner_id = $driver->id;
                $vehicle->shareCode = $vehicle->shareCode ?: (string) random_int(100000, 999999);
                $vehicle->vehicle_color = $v['vehicle_color'] ?? $vehicle->vehicle_color;
                $vehicle->vehicle_number = $v['vehicle_number'];
                $vehicle->vehicle_verification_status = $vehicle->vehicle_verification_status ?: 2;
                $vehicle->save();
                if (method_exists($driver, 'DriverVehicle')) {
                    $driver->DriverVehicle()->syncWithoutDetaching([$vehicle->id => ['vehicle_active_status' => 1]]);
                }
            }
        }
    }

    public function canReceiveRequests(Driver $driver, array $payload): bool
    {
        $steps = $this->stepsFor($driver, $payload);
        $missing = $this->missingRequirements($driver, $payload, $steps);
        return empty($missing) && (int) $driver->driver_admin_status === 1 && (int) $driver->driver_delete !== 1;
    }

    public function availableSegments(Driver $driver)
    {
        $merchantId = $driver->merchant_id;
        return Segment::query()
            ->whereHas('Merchant', fn ($q) => $q->where('merchants.id', $merchantId))
            ->with('SegmentGroup')
            ->orderBy('id')
            ->get();
    }

    public function availableServiceTypes(Driver $driver, array $segmentIds)
    {
        $merchantId = $driver->merchant_id;
        $q = ServiceType::query()->whereHas('Merchant', fn ($q) => $q->where('merchants.id', $merchantId));
        if (!empty($segmentIds)) $q->whereIn('segment_id', $segmentIds);
        return $q->orderBy('segment_id')->orderBy('id')->get();
    }
}
