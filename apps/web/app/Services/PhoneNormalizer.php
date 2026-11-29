<?php

namespace App\Services;

class PhoneNormalizer
{
    public static function normalize(?string $raw, ?string $defaultCountryCode = null): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || str_contains($trimmed, '@g.us') || str_contains($trimmed, 'broadcast')) {
            return null;
        }

        if (str_contains($trimmed, '@')) {
            $trimmed = explode('@', $trimmed, 2)[0];
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }

        $countryCode = $defaultCountryCode ?: (string) config('wagateway.default_country_code', '62');

        if (str_starts_with($digits, '0')) {
            $digits = $countryCode . substr($digits, 1);
        }

        $len = strlen($digits);
        if ($len < 8 || $len > 16) {
            return null;
        }

        return $digits;
    }
}
