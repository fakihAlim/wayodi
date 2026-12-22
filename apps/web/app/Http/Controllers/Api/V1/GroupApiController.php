<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\WaEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class GroupApiController extends Controller
{
    public function index(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            return response()->json([
                'success' => true,
                'data' => $engine->listGroups($device),
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUPS_FETCH_FAILED', $e->getMessage());
        }
    }

    public function store(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:25'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['string', 'max:60'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'data' => $engine->createGroup($device, $validated['name'], $validated['participants']),
            ], 201);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_CREATE_FAILED', $e->getMessage());
        }
    }

    public function show(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            return response()->json([
                'success' => true,
                'data' => $engine->getGroupDetail($device, $jid),
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_DETAIL_FAILED', $e->getMessage());
        }
    }

    public function update(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:25'],
            'topic' => ['nullable', 'string', 'max:2000'],
        ]);

        if (empty($validated['name']) && empty($validated['topic'])) {
            return $this->errorResponse('VALIDATION_ERROR', 'Isi minimal field name atau topic.');
        }

        try {
            $engine->updateGroupInfo($device, $jid, $validated['name'] ?? null, $validated['topic'] ?? null);

            return response()->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_UPDATE_FAILED', $e->getMessage());
        }
    }

    public function participants(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['add', 'remove', 'promote', 'demote'])],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['string', 'max:60'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'data' => $engine->updateGroupParticipants($device, $jid, $validated['action'], $validated['participants']),
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_PARTICIPANTS_FAILED', $e->getMessage());
        }
    }

    public function inviteLink(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $reset = filter_var($request->query('reset', false), FILTER_VALIDATE_BOOLEAN);

        try {
            return response()->json([
                'success' => true,
                'data' => [
                    'invite_link' => $engine->getGroupInviteLink($device, $jid, $reset),
                ],
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_INVITE_FAILED', $e->getMessage());
        }
    }

    public function leave(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        try {
            $engine->leaveGroup($device, $jid);

            return response()->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_LEAVE_FAILED', $e->getMessage());
        }
    }

    public function join(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'invite_link' => ['nullable', 'string', 'max:300'],
            'code' => ['nullable', 'string', 'max:120'],
        ]);

        $link = (string) ($validated['invite_link'] ?? $validated['code'] ?? '');
        if ($link === '') {
            return $this->errorResponse('VALIDATION_ERROR', 'Field invite_link atau code wajib diisi.');
        }

        try {
            return response()->json([
                'success' => true,
                'data' => $engine->joinGroup($device, $link),
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_JOIN_FAILED', $e->getMessage());
        }
    }

    public function settings(Request $request, string $jid, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'announce' => ['nullable', 'boolean'],
            'locked' => ['nullable', 'boolean'],
            'approval_mode' => ['nullable', 'boolean'],
            'ephemeral_sec' => ['nullable', 'integer', Rule::in([0, 86400, 604800, 7776000])],
        ]);

        $payload = array_filter($validated, fn ($v) => $v !== null);
        if ($payload === []) {
            return $this->errorResponse('VALIDATION_ERROR', 'Isi minimal satu pengaturan (announce, locked, approval_mode, ephemeral_sec).');
        }

        try {
            $engine->updateGroupSettings($device, $jid, $payload);

            return response()->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->errorResponse('GROUP_SETTINGS_FAILED', $e->getMessage());
        }
    }

    protected function errorResponse(string $code, string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], 422);
    }
}
