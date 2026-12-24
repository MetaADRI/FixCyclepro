<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ServiceAreaSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('service_areas')) {
            return;
        }
        $now = now();

        $areas = [
            [
                'name' => 'Lusaka',
                'slug' => 'lusaka',
                'center_lat' => -15.4167,
                'center_lng' => 28.2833,
                'default_radius_km' => 10,
                'max_radius_km' => 30,
                'min_lat' => -15.6500,
                'max_lat' => -15.2000,
                'min_lng' => 28.0500,
                'max_lng' => 28.5500,
                'is_enabled' => true,
                'sort_order' => 1,
                'neighbourhoods' => $this->lusakaNeighbourhoods(),
            ],
            ['name' => 'Kafue', 'slug' => 'kafue', 'center_lat' => -15.7691, 'center_lng' => 28.1814, 'default_radius_km' => 10, 'max_radius_km' => 25, 'min_lat'=>-15.9000,'max_lat'=>-15.6400,'min_lng'=>28.0500,'max_lng'=>28.3200,'is_enabled' => false, 'sort_order' => 2, 'neighbourhoods' => []],
            ['name' => 'Ndola', 'slug' => 'ndola', 'center_lat' => -12.9587, 'center_lng' => 28.6366, 'default_radius_km' => 10, 'max_radius_km' => 30, 'min_lat'=>-13.1000,'max_lat'=>-12.8200,'min_lng'=>28.5000,'max_lng'=>28.7800,'is_enabled' => false, 'sort_order' => 3, 'neighbourhoods' => []],
            ['name' => 'Kitwe', 'slug' => 'kitwe', 'center_lat' => -12.8024, 'center_lng' => 28.2132, 'default_radius_km' => 10, 'max_radius_km' => 30, 'min_lat'=>-12.9500,'max_lat'=>-12.6800,'min_lng'=>28.0600,'max_lng'=>28.3600,'is_enabled' => false, 'sort_order' => 4, 'neighbourhoods' => []],
            ['name' => 'Livingstone', 'slug' => 'livingstone', 'center_lat' => -17.8419, 'center_lng' => 25.8543, 'default_radius_km' => 10, 'max_radius_km' => 25, 'min_lat'=>-17.9500,'max_lat'=>-17.7300,'min_lng'=>25.7300,'max_lng'=>25.9800,'is_enabled' => false, 'sort_order' => 5, 'neighbourhoods' => []],
        ];

        foreach ($areas as $area) {
            $neighbourhoods = $area['neighbourhoods'];
            unset($area['neighbourhoods']);
            $existing = DB::table('service_areas')->where('slug', $area['slug'])->first();
            $payload = $area + ['updated_at' => $now];
            if ($existing) {
                DB::table('service_areas')->where('id', $existing->id)->update($payload);
                $areaId = $existing->id;
            } else {
                $payload['created_at'] = $now;
                $areaId = DB::table('service_areas')->insertGetId($payload);
            }

            if (Schema::hasTable('service_area_neighbourhoods')) {
                foreach ($neighbourhoods as $i => $n) {
                    $row = [
                        'service_area_id' => $areaId,
                        'name' => $n['name'],
                        'slug' => Str::slug($n['name']),
                        'lat' => $n['lat'],
                        'lng' => $n['lng'],
                        'is_enabled' => true,
                        'sort_order' => $i + 1,
                        'updated_at' => $now,
                    ];
                    $existingN = DB::table('service_area_neighbourhoods')
                        ->where('service_area_id', $areaId)
                        ->where('slug', Str::slug($n['name']))
                        ->first();
                    if ($existingN) {
                        DB::table('service_area_neighbourhoods')->where('id', $existingN->id)->update($row);
                    } else {
                        $row['created_at'] = $now;
                        DB::table('service_area_neighbourhoods')->insert($row);
                    }
                }
            }
        }
    }

    private function lusakaNeighbourhoods(): array
    {
        return [
            ['name' => 'Kabulonga', 'lat' => -15.4320, 'lng' => 28.3380],
            ['name' => 'Woodlands', 'lat' => -15.4300, 'lng' => 28.3140],
            ['name' => 'Chilenje', 'lat' => -15.4540, 'lng' => 28.3380],
            ['name' => 'Matero', 'lat' => -15.3820, 'lng' => 28.2550],
            ['name' => 'Kalingalinga', 'lat' => -15.4090, 'lng' => 28.3330],
            ['name' => 'Kabwata', 'lat' => -15.4360, 'lng' => 28.2950],
            ['name' => 'Garden', 'lat' => -15.3910, 'lng' => 28.2870],
            ['name' => 'Chelston', 'lat' => -15.3700, 'lng' => 28.3910],
            ['name' => 'Roma', 'lat' => -15.3910, 'lng' => 28.3190],
            ['name' => 'Olympia', 'lat' => -15.4100, 'lng' => 28.3100],
            ['name' => 'Northmead', 'lat' => -15.4040, 'lng' => 28.3060],
            ['name' => 'Avondale', 'lat' => -15.3820, 'lng' => 28.3950],
            ['name' => 'Chawama', 'lat' => -15.4630, 'lng' => 28.2740],
            ['name' => 'Emmasdale', 'lat' => -15.3950, 'lng' => 28.2700],
            ['name' => 'Libala', 'lat' => -15.4420, 'lng' => 28.3140],
            ['name' => 'Chainda', 'lat' => -15.3800, 'lng' => 28.3560],
            ['name' => 'Makeni', 'lat' => -15.4710, 'lng' => 28.2850],
            ['name' => 'Chamba Valley', 'lat' => -15.3520, 'lng' => 28.3600],
            ['name' => 'Kamwala', 'lat' => -15.4240, 'lng' => 28.2920],
            ['name' => 'Rhodes Park', 'lat' => -15.4100, 'lng' => 28.2950],
            ['name' => 'Meanwood', 'lat' => -15.3680, 'lng' => 28.3420],
            ['name' => 'PHI', 'lat' => -15.3920, 'lng' => 28.3170],
        ];
    }
}
