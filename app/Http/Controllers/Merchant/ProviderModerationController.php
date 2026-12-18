<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Provider\ProviderNoShowReport;
use App\Models\Provider\ProviderPenalty;
use App\Services\Provider\ProviderReliabilityService;
use App\Traits\MerchantTrait;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProviderModerationController extends Controller
{
    use MerchantTrait;

    public function __construct(private ProviderReliabilityService $reliability)
    {
    }

    public function index()
    {
        $merchant = get_merchant_id(false);
        $merchantId = (int) ($merchant->id ?? 0);
        $driverIds = Driver::where('merchant_id', $merchantId)->pluck('id')->all();
        $allowed = array_map('intval', $driverIds);
        $cases = array_values(array_filter(
            $this->reliability->pendingCases(100),
            fn ($case) => in_array((int) ($case['provider_id'] ?? 0), $allowed, true)
        ));
        $penalties = ProviderPenalty::whereIn('driver_id', $allowed)
            ->whereIn('status', ['active', 'appealed'])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function ($penalty) {
                return [
                    'id' => (int) $penalty->id,
                    'provider_id' => (int) $penalty->driver_id,
                    'provider' => optional(Driver::find($penalty->driver_id))->first_name ?? ('Provider #' . $penalty->driver_id),
                    'type' => (string) $penalty->type,
                    'status' => (string) $penalty->status,
                    'stars' => $penalty->stars !== null ? (int) $penalty->stars : null,
                    'reason' => $penalty->reason,
                    'appeal_note' => $penalty->appeal_note,
                ];
            })
            ->all();

        return view('merchant.provider-moderation.index', [
            'cases' => $cases,
            'penalties' => $penalties,
            'merchant_id' => $merchantId,
            'string_file' => $this->getStringFile($merchantId),
        ]);
    }

    public function resolve(Request $request, int $id)
    {
        $this->assertMerchantReport($id);
        $data = $request->validate([
            'decision' => 'required|in:dismiss,uphold_reason,uphold_no_reason',
            'note' => 'nullable|string|max:2000',
        ]);

        try {
            $this->reliability->resolveDispute(
                ProviderNoShowReport::findOrFail($id),
                $data['decision'],
                $data['note'] ?? null,
                auth('merchant')->id()
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('merchant.provider-moderation.index')->with('status', 'Report resolved.');
    }

    public function reverse(Request $request, int $id)
    {
        $this->assertMerchantPenalty($id);
        $data = $request->validate([
            'note' => 'nullable|string|max:2000',
        ]);

        $this->reliability->reversePenalty(
            ProviderPenalty::findOrFail($id),
            auth('merchant')->id(),
            $data['note'] ?? null
        );

        return redirect()->route('merchant.provider-moderation.index')->with('status', 'Penalty reversed.');
    }

    private function assertMerchantReport(int $id): void
    {
        $report = ProviderNoShowReport::findOrFail($id);
        $this->assertMerchantDriver((int) $report->driver_id);
    }

    private function assertMerchantPenalty(int $id): void
    {
        $penalty = ProviderPenalty::findOrFail($id);
        $this->assertMerchantDriver((int) $penalty->driver_id);
    }

    private function assertMerchantDriver(int $driverId): void
    {
        $merchant = get_merchant_id(false);
        $driver = Driver::findOrFail($driverId);
        abort_if((int) ($merchant->id ?? 0) !== (int) $driver->merchant_id, 403);
    }
}
