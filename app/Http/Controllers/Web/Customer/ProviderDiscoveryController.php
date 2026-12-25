<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Segment;
use App\Models\ServiceType;
use App\Services\Provider\ProviderDiscoveryService;
use App\Services\Provider\ServiceAreaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ProviderDiscoveryController extends Controller
{
    public function index(ServiceAreaService $areas)
    {
        $serviceAreas = collect();
        if (Schema::hasTable('service_areas')) {
            $serviceAreas = $areas->enabledAreas()->map(fn($a)=>[
                'id'=>$a->id,'name'=>$a->name,'slug'=>$a->slug,'city'=>$a->city,'center_lat'=>$a->center_lat,'center_lng'=>$a->center_lng,
                'default_radius_km'=>$a->default_radius_km,'max_radius_km'=>$a->max_radius_km,
                'min_lat'=>$a->min_lat,'max_lat'=>$a->max_lat,'min_lng'=>$a->min_lng,'max_lng'=>$a->max_lng,
                'neighbourhoods'=>$a->neighbourhoods->map(fn($n)=>['id'=>$n->id,'name'=>$n->name,'lat'=>$n->lat,'lng'=>$n->lng])->values(),
            ])->values();
        }
        $segments = Schema::hasTable('segments') ? Segment::query()->where(function($q){ $q->where('is_coming_soon',0)->orWhereNull('is_coming_soon'); })->orderBy('slag')->get(['id','name','slag','segment_group_id']) : collect();
        $serviceTypes = Schema::hasTable('service_types') ? ServiceType::query()->orderBy('serviceName')->limit(200)->get(['id','serviceName','segment_id']) : collect();
        $primary = $serviceAreas->first();
        $mapBounds = ($primary && $primary['min_lat'] !== null && $primary['max_lat'] !== null && $primary['min_lng'] !== null && $primary['max_lng'] !== null)
            ? [[(float)$primary['min_lat'], (float)$primary['min_lng']], [(float)$primary['max_lat'], (float)$primary['max_lng']]]
            : [[-15.65, 28.05], [-15.20, 28.55]];
        return view('web.app.discover', [
            'serviceAreas'=>$serviceAreas,
            'segments'=>$segments,
            'serviceTypes'=>$serviceTypes,
            'mapBounds'=>$mapBounds,
            'mapTileUrl'=>config('web.map_tile_url'),
            'mapTileAttribution'=>config('web.map_tile_attribution'),
        ]);
    }

    public function providers(Request $request, ProviderDiscoveryService $discovery)
    {
        $data = $request->validate([
            'lat'=>'nullable|numeric','lng'=>'nullable|numeric','radius_km'=>'nullable|numeric|min:1|max:50',
            'service_type_id'=>'nullable|integer','segment_id'=>'nullable|integer','min_rating'=>'nullable|numeric|min:0|max:5',
            'max_price'=>'nullable|numeric|min:0','sort'=>'nullable|in:distance,rating,price','include_offline'=>'nullable',
            'rate_type'=>'nullable|string|in:any,per_hour,per_job,per_day,per_week,per_month,per_quarter,per_year',
            'work_type'=>'nullable|string|in:any,piecework,part_time,full_time,freelance,contract',
        ]);
        $data['include_offline'] = $request->boolean('include_offline');
        $result = $discovery->findActiveProviders($data);
        return response()->json(['ok'=>true,'data'=>$result['providers'],'area'=>$result['area'],'message'=>$result['message']]);
    }

    public function serviceAreas(ServiceAreaService $areas)
    {
        if (!Schema::hasTable('service_areas')) return response()->json(['ok'=>true,'data'=>[]]);
        return response()->json(['ok'=>true,'data'=>$areas->enabledAreas()->map(fn($a)=>[
            'id'=>$a->id,'name'=>$a->name,'slug'=>$a->slug,'center_lat'=>$a->center_lat,'center_lng'=>$a->center_lng,
            'default_radius_km'=>$a->default_radius_km,'max_radius_km'=>$a->max_radius_km,
            'neighbourhoods'=>$a->neighbourhoods->map(fn($n)=>['id'=>$n->id,'name'=>$n->name,'lat'=>$n->lat,'lng'=>$n->lng])->values(),
        ])->values()]);
    }

    public function geocode(Request $request)
    {
        $request->validate(['q'=>'required|string|min:2|max:120']);
        $q = trim((string)$request->query('q'));
        $key = 'geo:'.md5(mb_strtolower($q));
        $this->throttleNominatim($request);
        $data = Cache::remember($key, now()->addHours(6), function() use ($q) {
            $res = Http::timeout(8)->withHeaders(['User-Agent'=>'FixCycle/1.0 (support@fixcycle.app)'])->get(rtrim(config('web.nominatim_base_url'),'/').'/search', [
                'q'=>$q,
                'format'=>'jsonv2',
                'addressdetails'=>1,
                'limit'=>6,
                'countrycodes'=>config('web.nominatim_country_codes','zm'),
            ]);
            if (!$res->ok()) return [];
            return collect($res->json())->map(fn($r)=>[
                'label'=>$r['display_name'] ?? '',
                'lat'=>isset($r['lat']) ? (float)$r['lat'] : null,
                'lng'=>isset($r['lon']) ? (float)$r['lon'] : null,
                'type'=>$r['type'] ?? null,
            ])->filter(fn($r)=>$r['lat']!==null && $r['lng']!==null)->values()->all();
        });
        return response()->json(['ok'=>true,'data'=>$data]);
    }

    public function reverse(Request $request)
    {
        $request->validate(['lat'=>'required|numeric','lng'=>'required|numeric']);
        $lat = round((float)$request->query('lat'), 5);
        $lng = round((float)$request->query('lng'), 5);
        $key = 'rev:'.md5($lat.','.$lng);
        $this->throttleNominatim($request);
        $data = Cache::remember($key, now()->addHours(6), function() use ($lat,$lng) {
            $res = Http::timeout(8)->withHeaders(['User-Agent'=>'FixCycle/1.0 (support@fixcycle.app)'])->get(rtrim(config('web.nominatim_base_url'),'/').'/reverse', [
                'lat'=>$lat,'lon'=>$lng,'format'=>'jsonv2','addressdetails'=>1,
            ]);
            if (!$res->ok()) return null;
            $j = $res->json();
            return ['label'=>$j['display_name'] ?? null,'lat'=>$lat,'lng'=>$lng];
        });
        return response()->json(['ok'=>true,'data'=>$data]);
    }

    private function throttleNominatim(Request $request): void
    {
        $ip = $request->ip() ?: 'global';
        $key = 'nom:'.sha1($ip);
        $count = (int) Cache::get($key, 0);
        if ($count >= 30) {
            abort(429, 'Too many map searches. Please wait a moment.');
        }
        Cache::put($key, $count + 1, now()->addMinute());
    }
}
