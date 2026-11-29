<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Device;
use App\Services\WaEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class NumberCheckApiController extends Controller
{
    public function check(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'numbers' => ['required', 'array', 'min:1', 'max:100'],
            'numbers.*' => ['required', 'string', 'max:30'],
        ]);

        if ($device->status !== 'connected') {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DEVICE_DISCONNECTED',
                    'message' => 'Perangkat WhatsApp harus dalam keadaan connected untuk memvalidasi nomor.',
                ],
            ], 409);
        }

        try {
            $results = $engine->checkNumbers($device, $validated['numbers']);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ENGINE_ERROR',
                    'message' => $e->getMessage(),
                ],
            ], 502);
        }

        foreach ($results as $item) {
            if (! empty($item['normalized'])) {
                Contact::query()
                    ->where('tenant_id', $device->tenant_id)
                    ->where('phone_number', $item['normalized'])
                    ->update([
                        'is_wa_registered' => (bool) ($item['is_registered'] ?? false),
                        'wa_verified_at' => now(),
                    ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }
}
