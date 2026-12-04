<?php

namespace App\Enums;

final class ProviderJobStatus
{
    public const IN_DRIVE = 1000;
    public const REQUESTED = 1001;
    public const ACCEPTED = 1002;
    public const ARRIVED = 1003;
    public const STARTED = 1004;
    public const COMPLETED = 1005;
    public const USER_CANCELLED = 1006;
    public const DRIVER_CANCELLED = 1007;
    public const ADMIN_CANCELLED = 1008;
    public const PARTIAL_ACCEPTED = 1012;
    public const EXPIRED = 1016;
    public const AUTO_EXPIRED = 1018;
    public const UPCOMING = 1019;

    public const PROVIDER_REQUESTED = 'requested';
    public const PROVIDER_OFFERED = 'offered';
    public const PROVIDER_ACCEPTED = 'accepted';
    public const PROVIDER_EN_ROUTE = 'en_route';
    public const PROVIDER_ARRIVED = 'arrived';
    public const PROVIDER_STARTED = 'started';
    public const PROVIDER_COMPLETED_PENDING_CONFIRMATION = 'completed_pending_confirmation';
    public const PROVIDER_COMPLETED = 'completed';
    public const PROVIDER_CANCELLED_BY_CUSTOMER = 'cancelled_by_customer';
    public const PROVIDER_CANCELLED_BY_PROVIDER = 'cancelled_by_provider';
    public const PROVIDER_CANCELLED_BY_ADMIN = 'cancelled_by_admin';
    public const PROVIDER_EXPIRED = 'expired';

    public static function legacyToProvider(int $status): string
    {
        return [
            self::IN_DRIVE => self::PROVIDER_OFFERED,
            self::REQUESTED => self::PROVIDER_REQUESTED,
            self::ACCEPTED => self::PROVIDER_ACCEPTED,
            self::ARRIVED => self::PROVIDER_ARRIVED,
            self::STARTED => self::PROVIDER_STARTED,
            self::COMPLETED => self::PROVIDER_COMPLETED,
            self::USER_CANCELLED => self::PROVIDER_CANCELLED_BY_CUSTOMER,
            self::DRIVER_CANCELLED => self::PROVIDER_CANCELLED_BY_PROVIDER,
            self::ADMIN_CANCELLED => self::PROVIDER_CANCELLED_BY_ADMIN,
            self::PARTIAL_ACCEPTED => self::PROVIDER_OFFERED,
            self::EXPIRED => self::PROVIDER_EXPIRED,
            self::AUTO_EXPIRED => self::PROVIDER_EXPIRED,
            self::UPCOMING => self::PROVIDER_REQUESTED,
        ][$status] ?? self::PROVIDER_REQUESTED;
    }

    public static function providerToLegacy(string $status): int
    {
        return [
            self::PROVIDER_REQUESTED => self::REQUESTED,
            self::PROVIDER_OFFERED => self::REQUESTED,
            self::PROVIDER_ACCEPTED => self::ACCEPTED,
            self::PROVIDER_EN_ROUTE => self::ACCEPTED,
            self::PROVIDER_ARRIVED => self::ARRIVED,
            self::PROVIDER_STARTED => self::STARTED,
            self::PROVIDER_COMPLETED_PENDING_CONFIRMATION => self::STARTED,
            self::PROVIDER_COMPLETED => self::COMPLETED,
            self::PROVIDER_CANCELLED_BY_CUSTOMER => self::USER_CANCELLED,
            self::PROVIDER_CANCELLED_BY_PROVIDER => self::DRIVER_CANCELLED,
            self::PROVIDER_CANCELLED_BY_ADMIN => self::ADMIN_CANCELLED,
            self::PROVIDER_EXPIRED => self::EXPIRED,
        ][$status] ?? self::REQUESTED;
    }

    public static function transitions(): array
    {
        return [
            self::REQUESTED => [self::ACCEPTED, self::ARRIVED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED, self::EXPIRED, self::AUTO_EXPIRED],
            self::PARTIAL_ACCEPTED => [self::ACCEPTED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED, self::EXPIRED, self::AUTO_EXPIRED],
            self::ACCEPTED => [self::ARRIVED, self::STARTED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED],
            self::ARRIVED => [self::STARTED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED],
            self::STARTED => [self::COMPLETED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED],
            self::UPCOMING => [self::REQUESTED, self::ACCEPTED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED, self::AUTO_EXPIRED],
            self::IN_DRIVE => [self::ACCEPTED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED, self::EXPIRED],
        ];
    }

    public static function canTransition(int $from, int $to): bool
    {
        if ($from === $to) {
            return true;
        }
        $allowed = self::transitions()[$from] ?? [];
        return in_array($to, $allowed, true);
    }

    public static function terminal(): array
    {
        return [self::COMPLETED, self::USER_CANCELLED, self::DRIVER_CANCELLED, self::ADMIN_CANCELLED, self::EXPIRED, self::AUTO_EXPIRED];
    }
}
