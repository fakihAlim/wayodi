<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceApiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        /** @var Subscription $subscription */
        $subscription = $request->attributes->get('subscription');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $device->id,
                'name' => $device->name,
                'phone_number' => $device->phone_number,
                'push_name' => $device->push_name,
                'status' => $device->status,
                'last_connected_at' => $device->last_connected_at?->toIso8601String(),
                'plan' => [
                    'name' => $subscription->plan?->name,
                    'monthly_limit' => $subscription->plan?->monthly_message_limit,
                    'messages_used' => $subscription->messages_used,
                    'remaining_quota' => $subscription->remainingMessages(),
                    'expires_at' => $subscription->expires_at?->toIso8601String(),
                ],
            ],
        ]);
    }
}
