<?php

use App\Enums\ProviderJobStatus;
use PHPUnit\Framework\TestCase;

class ProviderJobStatusTest extends TestCase
{
    public function test_legacy_status_codes_match_existing_contract(): void
    {
        $this->assertSame(1000, ProviderJobStatus::IN_DRIVE);
        $this->assertSame(1001, ProviderJobStatus::REQUESTED);
        $this->assertSame(1002, ProviderJobStatus::ACCEPTED);
        $this->assertSame(1003, ProviderJobStatus::ARRIVED);
        $this->assertSame(1004, ProviderJobStatus::STARTED);
        $this->assertSame(1005, ProviderJobStatus::COMPLETED);
        $this->assertSame(1006, ProviderJobStatus::USER_CANCELLED);
        $this->assertSame(1007, ProviderJobStatus::DRIVER_CANCELLED);
        $this->assertSame(1008, ProviderJobStatus::ADMIN_CANCELLED);
        $this->assertSame(1012, ProviderJobStatus::PARTIAL_ACCEPTED);
        $this->assertSame(1016, ProviderJobStatus::EXPIRED);
        $this->assertSame(1018, ProviderJobStatus::AUTO_EXPIRED);
        $this->assertSame(1019, ProviderJobStatus::UPCOMING);
    }

    public function test_provider_mapping_covers_known_legacy_codes(): void
    {
        $known = [1000,1001,1002,1003,1004,1005,1006,1007,1008,1012,1016,1018,1019];
        foreach ($known as $code) {
            $provider = ProviderJobStatus::legacyToProvider($code);
            $this->assertNotSame('', $provider);
            $this->assertIsInt(ProviderJobStatus::providerToLegacy($provider));
        }
    }

    public function test_terminal_statuses_are_stable(): void
    {
        $this->assertEqualsCanonicalizing([1005,1006,1007,1008,1016,1018], ProviderJobStatus::terminal());
    }
}
