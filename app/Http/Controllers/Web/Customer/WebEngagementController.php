<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Services\Web\WebEngagementService;
use Illuminate\Http\Request;

class WebEngagementController extends Controller
{
    public function __construct(private WebEngagementService $engagements)
    {
    }

    public function index()
    {
        return view('web.app.engagements');
    }

    public function create(Request $request)
    {
        $providerId = (int) $request->query('provider_id');
        abort_unless($providerId > 0, 404);

        $lat = $request->query('lat') !== null ? (float) $request->query('lat') : null;
        $lng = $request->query('lng') !== null ? (float) $request->query('lng') : null;
        $context = $this->engagements->createContext(null, $providerId, $lat, $lng, [
            'address' => $request->query('address'),
            'segment_id' => $request->query('segment_id'),
            'service_type_id' => $request->query('service_type_id'),
        ]);
        abort_unless($context, 404);

        return view('web.app.engagement-create', [
            'engagementProvider' => $context['profile'],
            'engagementContext' => $context['context'],
        ]);
    }

    public function show(int $id)
    {
        return view('web.app.engagement-show', ['engagementId' => $id]);
    }
}
