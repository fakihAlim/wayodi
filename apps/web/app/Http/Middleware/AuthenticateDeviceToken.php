<?php

namespace App\Http\Middleware;

use App\Exceptions\QuotaExceededException;
use App\Models\Device;
use App\Services\QuotaGuardService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeviceToken
{
    public function __construct(
        protected QuotaGuardService $quotaGuard,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (empty($token)) {
            $rawHeader = trim((string) $request->header('Authorization', ''));
            if ($rawHeader !== '' && ! str_starts_with(strtolower($rawHeader), 'bearer ')) {
                $token = $rawHeader;
            }
        }

        $device = Device::findByPlainToken((string) $token);
        if (! $device || ! $device->tenant) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_DEVICE_TOKEN',
                    'message' => 'Token API perangkat tidak valid atau sudah dicabut.',
                ],
            ], 401);
        }

        try {
            $subscription = $this->quotaGuard->ensureActiveSubscription($device->tenant);
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SUBSCRIPTION_INACTIVE',
                    'message' => $e->getMessage(),
                ],
            ], 403);
        }

        $request->attributes->set('device', $device);
        $request->attributes->set('tenant', $device->tenant);
        $request->attributes->set('subscription', $subscription);

        return $next($request);
    }
}
