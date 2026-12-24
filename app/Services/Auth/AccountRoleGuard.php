<?php

namespace App\Services\Auth;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Str;

class AccountRoleGuard
{
    public static function normalizePhone(string $phone): string
    {
        $raw = trim($phone);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return $raw;
        }

        if (strpos($digits, '00') === 0) {
            return '+' . ltrim(substr($digits, 2), '0');
        }
        if (strlen($digits) === 10 && strpos($digits, '0') === 0) {
            return '+260' . substr($digits, 1);
        }
        if (strlen($digits) === 11 && strpos($digits, '26') === 0) {
            return '+' . $digits;
        }
        if (strpos($raw, '+') === 0) {
            return '+' . $digits;
        }

        return '+' . $digits;
    }

    public static function phoneVariants(string $phone): array
    {
        $raw = trim($phone);
        $normalized = self::normalizePhone($raw);
        $digits = preg_replace('/\D+/', '', $normalized) ?? '';
        $variants = [$raw, $normalized];

        if ($digits !== '') {
            $variants[] = $digits;
            $variants[] = '+' . $digits;
            if (strpos($digits, '260') === 0) {
                $variants[] = '0' . substr($digits, 3);
            }
        }

        return array_values(array_unique(array_filter($variants, static function ($value) {
            return $value !== '';
        })));
    }

    public static function merchantScope(?int ...$merchantIds): array
    {
        $webMerchantId = (int) config('web.merchant_id');
        $ids = array_map('intval', array_merge($merchantIds, [$webMerchantId]));
        $ids = array_filter($ids, static function ($id) {
            return $id > 0;
        });

        return array_values(array_unique($ids));
    }

    public static function hasOtherRoleAccount(string $identifier, string $role, array $merchantIds = []): bool
    {
        $merchantIds = self::merchantScope(...$merchantIds);
        $table = $role === 'provider' ? 'drivers' : 'users';
        $phoneColumn = $role === 'provider' ? 'phoneNumber' : 'UserPhone';

        if (filter_var(trim($identifier), FILTER_VALIDATE_EMAIL)) {
            return $table === 'drivers'
                ? Driver::query()->whereIn('merchant_id', $merchantIds)
                    ->whereRaw('lower(email) = ?', [Str::lower(trim($identifier))])->exists()
                : User::query()->whereIn('merchant_id', $merchantIds)
                    ->whereRaw('lower(email) = ?', [Str::lower(trim($identifier))])->exists();
        }

        $variants = self::phoneVariants($identifier);
        $query = $table === 'drivers' ? Driver::query() : User::query();

        return $query->whereIn('merchant_id', $merchantIds)
            ->whereIn($phoneColumn, $variants)
            ->exists();
    }
}
