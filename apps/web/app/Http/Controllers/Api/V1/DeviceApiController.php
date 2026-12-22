<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Subscription;
use App\Services\WaEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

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

    public function reconnect(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            $data = $engine->reconnect($device);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RECONNECT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function groups(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            $groups = $engine->listGroups($device);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'GROUPS_FETCH_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    public function avatar(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            $avatar = $engine->getAvatar($device, $jid);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'AVATAR_FETCH_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $avatar,
        ]);
    }
}
