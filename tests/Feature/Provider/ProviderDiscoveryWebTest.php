<?php

namespace Tests\Feature\Provider;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProviderDiscoveryWebTest extends TestCase
{
    use DatabaseTransactions;

    public function test_service_areas_endpoint_returns_enabled_areas(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('service_areas')) {
            $this->markTestSkipped('service_areas table missing');
        }
        require_once __DIR__ . '/../../../database/seeders/ServiceAreaSeeder.php';
        $this->seed(\Database\Seeders\ServiceAreaSeeder::class);
        $response = $this->getJson('/app/discover/service-areas');
        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertTrue(collect($response->json('data'))->contains(fn($a) => ($a['name'] ?? '') === 'Lusaka'));
    }

    public function test_geocode_endpoint_uses_nominatim_proxy_and_caches(): void
    {
        Cache::flush();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['display_name' => 'Kabulonga, Lusaka, Zambia', 'lat' => '-15.45', 'lon' => '28.33', 'type' => 'suburb'],
            ], 200),
        ]);

        $r1 = $this->getJson('/app/discover/geocode?q=Kabulonga');
        $r1->assertOk()->assertJsonPath('data.0.label', 'Kabulonga, Lusaka, Zambia');

        $r2 = $this->getJson('/app/discover/geocode?q=Kabulonga');
        $r2->assertOk()->assertJsonPath('data.0.lat', -15.45);

        Http::assertSentCount(1);
    }

    public function test_reverse_endpoint_returns_label(): void
    {
        Cache::flush();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Lusaka, Zambia',
            ], 200),
        ]);

        $r = $this->getJson('/app/discover/reverse?lat=-15.4167&lng=28.2833');
        $r->assertOk()->assertJsonPath('data.label', 'Lusaka, Zambia');
    }
}
