<?php

namespace App\Services;

class WebhookUrlGuard
{
    /**
     * Validate outbound HTTP(S) URLs against SSRF targets (loopback, private, link-local, reserved IPs).
     *
     * @param callable(string): array<int, string>|null $resolver
     * @return array{allowed: bool, reason: ?string}
     */
    public static function check(string $url, bool $allowPrivate = false, ?callable $resolver = null): array
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return ['allowed' => false, 'reason' => 'URL webhook kosong.'];
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return ['allowed' => false, 'reason' => 'Format URL webhook tidak valid.'];
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['allowed' => false, 'reason' => 'Skema URL harus http atau https.'];
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '') {
            return ['allowed' => false, 'reason' => 'Host URL webhook tidak ditemukan.'];
        }

        if ($allowPrivate) {
            return ['allowed' => true, 'reason' => null];
        }

        if (in_array($host, ['localhost', 'localhost.localdomain', 'metadata.google.internal'], true) || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
            return ['allowed' => false, 'reason' => "Host internal '{$host}' diblokir demi keamanan (SSRF)."];
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host)
                ? ['allowed' => true, 'reason' => null]
                : ['allowed' => false, 'reason' => "IP privat/lokal '{$host}' diblokir demi keamanan (SSRF)."];
        }

        $ips = $resolver !== null
            ? $resolver($host)
            : self::resolveHostIps($host);

        if ($ips === []) {
            return ['allowed' => false, 'reason' => "Host '{$host}' tidak dapat di-resolve."];
        }

        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                return ['allowed' => false, 'reason' => "Host '{$host}' mengarah ke IP privat/lokal '{$ip}' (diblokir SSRF)."];
            }
        }

        return ['allowed' => true, 'reason' => null];
    }

    public static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }

    /**
     * @return array<int, string>
     */
    protected static function resolveHostIps(string $host): array
    {
        $ips = [];
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }

        if (function_exists('dns_get_record')) {
            $v6 = @dns_get_record($host, DNS_AAAA);
            if (is_array($v6)) {
                foreach ($v6 as $rec) {
                    if (! empty($rec['ipv6'])) {
                        $ips[] = (string) $rec['ipv6'];
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
