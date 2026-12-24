<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $groups = $this->ensureSegmentGroups($now);
        $catalog = $this->catalog();
        $segmentOrder = 10;
        foreach ($catalog as $groupName => $services) {
            $segment = $this->ensureSegment($groupName, $groups, $segmentOrder, $now);
            $this->ensureSegmentTranslations((int) $segment->id, $groupName, $now);
            $this->attachSegmentToMerchants((int) $segment->id);
            $serviceOrder = 10;
            foreach ($services as $serviceName) {
                $service = $this->ensureServiceType((int) $segment->id, $serviceName, $serviceOrder, $now);
                $this->ensureServiceTranslation((int) $service->id, $serviceName);
                $this->attachServiceTypeToMerchants((int) $service->id, (int) $segment->id, $serviceOrder);
                $serviceOrder += 10;
            }
            $segmentOrder += 10;
        }
        if (Schema::hasColumn('segments', 'is_catalog_active')) {
            DB::table('segments')->whereIn('slag', ['RIDE', 'DELIVERY', 'TAXI'])->update(['is_catalog_active' => true]);
        }
    }

    private function ensureSegmentGroups($now): array
    {
        $wanted = ['Mobility','Home repair and building','Home and domestic','Transport & Delivery','Vehicle services','Food and events','Beauty and personal','Tech and office','Education and training','Care and health support','Farm and outdoor','Security','Other'];
        $map = [];
        foreach ($wanted as $name) {
            $existing = DB::table('segment_groups')->where('group_name', $name)->first();
            if ($existing) { $map[$name] = $existing->id; continue; }
            $data = ['group_name' => $name];
            if (Schema::hasColumn('segment_groups', 'status')) $data['status'] = 1;
            if (Schema::hasColumn('segment_groups', 'created_at')) $data['created_at'] = $now;
            if (Schema::hasColumn('segment_groups', 'updated_at')) $data['updated_at'] = $now;
            $map[$name] = DB::table('segment_groups')->insertGetId($data);
        }
        $mobility = DB::table('segment_groups')->where('group_name', 'Mobility')->first();
        if ($mobility) $map['Mobility'] = $mobility->id;
        return $map;
    }

    private function ensureSegment(string $groupName, array $groups, int $order, $now)
    {
        $slug = $this->slug($groupName);
        $existing = DB::table('segments')->where('slag', $slug)->first();
        $groupId = $groups[$groupName] ?? $groups['Other'] ?? array_values($groups)[0];
        $subGroup = $this->subGroupFor($groupName);
        $data = ['slag' => $slug, 'segment_group_id' => $groupId, 'sub_group_for_app' => $subGroup, 'sub_group_for_admin' => $subGroup, 'is_coming_soon' => 0, 'name' => $groupName];
        if (Schema::hasColumn('segments', 'icon')) $data['icon'] = $this->iconForGroup($groupName);
        if (Schema::hasColumn('segments', 'display_order')) $data['display_order'] = $order;
        if (Schema::hasColumn('segments', 'is_catalog_active')) $data['is_catalog_active'] = true;
        if (Schema::hasColumn('segments', 'catalog_group')) $data['catalog_group'] = $groupName;
        if (Schema::hasColumn('segments', 'updated_at')) $data['updated_at'] = $now;
        if ($existing) { DB::table('segments')->where('id', $existing->id)->update($data); return DB::table('segments')->where('id', $existing->id)->first(); }
        if (Schema::hasColumn('segments', 'created_at')) $data['created_at'] = $now;
        $id = DB::table('segments')->insertGetId($data);
        return DB::table('segments')->where('id', $id)->first();
    }

    private function ensureSegmentTranslations(int $segmentId, string $name, $now): void
    {
        if (!Schema::hasTable('segment_translations')) return;
        $merchantIds = DB::table('merchants')->pluck('id');
        if ($merchantIds->isEmpty()) $merchantIds = collect([null]);
        foreach ($merchantIds as $merchantId) {
            $query = DB::table('segment_translations')->where('segment_id', $segmentId)->where('locale', 'en');
            if (Schema::hasColumn('segment_translations', 'merchant_id')) $query->where('merchant_id', $merchantId);
            $payload = ['name' => $name];
            if (Schema::hasColumn('segment_translations', 'updated_at')) $payload['updated_at'] = $now;
            if ($query->exists()) { $query->update($payload); continue; }
            $insert = ['segment_id' => $segmentId, 'name' => $name, 'locale' => 'en'];
            if (Schema::hasColumn('segment_translations', 'merchant_id')) $insert['merchant_id'] = $merchantId;
            if (Schema::hasColumn('segment_translations', 'created_at')) $insert['created_at'] = $now;
            if (Schema::hasColumn('segment_translations', 'updated_at')) $insert['updated_at'] = $now;
            DB::table('segment_translations')->insert($insert);
        }
    }

    private function ensureServiceType(int $segmentId, string $name, int $order, $now)
    {
        $existing = DB::table('service_types')->where('segment_id', $segmentId)->where('serviceName', $name)->first();
        $data = ['segment_id' => $segmentId, 'serviceName' => $name, 'serviceStatus' => 1, 'type' => 1];
        if (Schema::hasColumn('service_types', 'display_order')) $data['display_order'] = $order;
        if (Schema::hasColumn('service_types', 'is_catalog_active')) $data['is_catalog_active'] = true;
        if (Schema::hasColumn('service_types', 'icon')) $data['icon'] = null;
        if (Schema::hasColumn('service_types', 'credentials_recommended')) $data['credentials_recommended'] = in_array($name, ['Physiotherapist (credentials recommended)'], true);
        if (Schema::hasColumn('service_types', 'updated_at')) $data['updated_at'] = $now;
        if ($existing) { DB::table('service_types')->where('id', $existing->id)->update($data); return DB::table('service_types')->where('id', $existing->id)->first(); }
        if (Schema::hasColumn('service_types', 'created_at')) $data['created_at'] = $now;
        $id = DB::table('service_types')->insertGetId($data);
        return DB::table('service_types')->where('id', $id)->first();
    }

    private function ensureServiceTranslation(int $serviceTypeId, string $name): void
    {
        if (!Schema::hasTable('service_translations')) return;
        $merchantIds = DB::table('merchants')->pluck('id');
        if ($merchantIds->isEmpty()) $merchantIds = collect([null]);
        foreach ($merchantIds as $merchantId) {
            $query = DB::table('service_translations')->where('service_type_id', $serviceTypeId)->where('locale', 'en');
            if (Schema::hasColumn('service_translations', 'merchant_id')) $query->where('merchant_id', $merchantId);
            $payload = ['name' => $name];
            if (Schema::hasColumn('service_translations', 'description')) $payload['description'] = $name;
            if ($query->exists()) { $query->update($payload); continue; }
            $insert = ['service_type_id' => $serviceTypeId, 'name' => $name, 'locale' => 'en'];
            if (Schema::hasColumn('service_translations', 'merchant_id')) $insert['merchant_id'] = $merchantId;
            if (Schema::hasColumn('service_translations', 'description')) $insert['description'] = $name;
            DB::table('service_translations')->insert($insert);
        }
    }

    private function attachSegmentToMerchants(int $segmentId): void
    {
        if (!Schema::hasTable('merchant_segment')) return;
        foreach (DB::table('merchants')->pluck('id') as $merchantId) {
            $exists = DB::table('merchant_segment')->where('merchant_id', $merchantId)->where('segment_id', $segmentId)->exists();
            if ($exists) continue;
            $row = ['merchant_id' => $merchantId, 'segment_id' => $segmentId];
            if (Schema::hasColumn('merchant_segment', 'is_coming_soon')) $row['is_coming_soon'] = 0;
            if (Schema::hasColumn('merchant_segment', 'sequence')) $row['sequence'] = 99;
            DB::table('merchant_segment')->insert($row);
        }
    }

    private function attachServiceTypeToMerchants(int $serviceTypeId, int $segmentId, int $sequence): void
    {
        if (!Schema::hasTable('merchant_service_type')) return;
        foreach (DB::table('merchants')->pluck('id') as $merchantId) {
            $exists = DB::table('merchant_service_type')->where('merchant_id', $merchantId)->where('service_type_id', $serviceTypeId)->exists();
            $payload = ['segment_id' => $segmentId];
            if (Schema::hasColumn('merchant_service_type', 'sequence')) $payload['sequence'] = $sequence;
            if ($exists) { DB::table('merchant_service_type')->where('merchant_id', $merchantId)->where('service_type_id', $serviceTypeId)->update($payload); continue; }
            $payload['merchant_id'] = $merchantId;
            $payload['service_type_id'] = $serviceTypeId;
            DB::table('merchant_service_type')->insert($payload);
        }
    }

    private function slug(string $name): string { return trim(strtoupper(preg_replace('/[^A-Z0-9]+/', '_', strtoupper($name))), '_'); }
    private function subGroupFor(string $groupName): int { return in_array($groupName, ['Transport & Delivery', 'Vehicle services'], true) ? 1 : 2; }
    private function iconForGroup(string $groupName): string
    {
        return [
            'Home repair and building' => 'build', 'Home and domestic' => 'home', 'Transport & Delivery' => 'local_shipping', 'Vehicle services' => 'directions_car',
            'Food and events' => 'celebration', 'Beauty and personal' => 'spa', 'Tech and office' => 'computer', 'Education and training' => 'school',
            'Care and health support' => 'health_and_safety', 'Farm and outdoor' => 'agriculture', 'Security' => 'shield', 'Other' => 'category',
        ][$groupName] ?? 'category';
    }

    private function catalog(): array
    {
        return [
            'Home repair and building' => ['Electrician','Plumber','Carpenter/Woodworker','Bricklayer/Builder','Painter','Welder/Fabricator','Tiler','Roofer','Plasterer','Ceiling/Gypsum installer','Glazier','Aluminium and window fitter','Locksmith','Borehole and pump technician','Solar installer','CCTV and alarm installer','Electric fence installer','Gate automation technician','Generator technician','Air-conditioning and refrigeration technician','Appliance repair','DStv and satellite installer','Handyman'],
            'Home and domestic' => ['Maid/Housekeeper','House cleaner','Laundry and ironing','Nanny/Childminder','Gardener/Landscaper','Pest control and fumigation','Rubbish removal','Carpet and upholstery cleaning','Tank and water-tank cleaning','Office cleaner'],
            'Transport & Delivery' => ['Taxi driver','Motorbike taxi','Private driver/Chauffeur','Delivery rider','Courier','Pickup and truck hire','Moving and removals','Airport transfer','Bus/Minibus charter','Driving instructor'],
            'Vehicle services' => ['Mobile mechanic','Auto electrician','Panel beater','Spray painter','Tyre fitter/Vulcanizer','Car wash','Towing','Windscreen fitter','Car air-conditioning'],
            'Food and events' => ['Chef','Caterer','Baker/Cake maker','Event decorator','DJ/MC','Photographer','Videographer','Tent and chair hire','Bartender/Waiter','Event planner'],
            'Beauty and personal' => ['Hairdresser','Braider','Barber','Makeup artist','Nail technician','Massage therapist','Tailor/Seamstress','Shoemaker/Cobbler'],
            'Tech and office' => ['Phone repair','Laptop/Computer repair','IT support','Networking/WiFi installer','Web developer','Graphic designer','Printing','Typing and admin support'],
            'Education and training' => ['Home tutor','Music teacher','Language teacher','Fitness trainer'],
            'Care and health support' => ['Caregiver','Home nurse','Physiotherapist (credentials recommended)'],
            'Farm and outdoor' => ['Farm hand','Veterinarian/Animal care','Tree felling and pruning'],
            'Security' => ['Security guard','Security company'],
            'Other' => ['Other (specify)'],
        ];
    }
}
