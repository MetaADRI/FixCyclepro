<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Http\Controllers\Helper\CommonController;
use PHPUnit\Framework\TestCase;

class ProviderStatusMappingDriftTest extends TestCase
{
    public function test_provider_mapping_matches_common_controller_booking_status_codes(): void
    {
        $stringFile = 'all_in_one';
        $map = [
            1000 => CommonController::BookingStatus(1000, $stringFile),
            1001 => CommonController::BookingStatus(1001, $stringFile),
            1002 => CommonController::BookingStatus(1002, $stringFile),
            1003 => CommonController::BookingStatus(1003, $stringFile),
            1004 => CommonController::BookingStatus(1004, $stringFile),
            1005 => CommonController::BookingStatus(1005, $stringFile),
            1006 => CommonController::BookingStatus(1006, $stringFile),
            1007 => CommonController::BookingStatus(1007, $stringFile),
            1008 => CommonController::BookingStatus(1008, $stringFile),
            1012 => CommonController::BookingStatus(1012, $stringFile),
            1016 => null, // used by BookingController flows; not present in CommonController switch
            1018 => CommonController::BookingStatus(1018, $stringFile),
            1019 => CommonController::BookingStatus(1019, $stringFile),
        ];

        foreach ($map as $code => $legacyText) {
            $this->assertNotSame('', ProviderJobStatus::legacyToProvider($code), "Missing provider mapping for {$code}");
            if ($code !== 1016) {
                $this->assertNotNull($legacyText, "CommonController missing code {$code}");
                $this->assertNotSame('', $legacyText);
            }
        }

        $this->assertSame(ProviderJobStatus::EXPIRED, ProviderJobStatus::legacyToProvider(1016));
    }
}
