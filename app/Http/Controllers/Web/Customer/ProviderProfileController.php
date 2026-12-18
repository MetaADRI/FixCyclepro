<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Services\Provider\ProviderProfileService;
use Illuminate\Http\Request;

class ProviderProfileController extends Controller
{
    public function show(Request $request, int $id, ProviderProfileService $profiles)
    {
        $driver = $profiles->find($id);
        abort_unless($driver, 404);
        $profile = $profiles->build($driver, $request->query('lat') !== null ? (float)$request->query('lat') : null, $request->query('lng') !== null ? (float)$request->query('lng') : null);
        return view('web.app.provider-profile', [
            'profile' => $profile,
            'requestContext' => [
                'lat' => $request->query('lat'),
                'lng' => $request->query('lng'),
                'address' => $request->query('address'),
                'segment_id' => $request->query('segment_id'),
                'service_type_id' => $request->query('service_type_id'),
            ],
        ]);
    }
}
