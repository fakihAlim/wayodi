<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Message;
use App\Services\MessageDispatcher;
use App\Services\WaEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Throwable;

class MessageApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $query = Message::query()
            ->where('device_id', $device->id)
            ->latest('created_at');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('direction')) {
            $query->where('direction', (string) $request->query('direction'));
        }
        if ($request->filled('to')) {
            $query->where('phone_number', (string) $request->query('to'));
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 25)));
        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => collect($paginator->items())->map(fn (Message $m) => $this->transformMessage($m))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $message = Message::query()
            ->where('device_id', $device->id)
            ->where('id', $id)
            ->first();

        if (! $message) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'MESSAGE_NOT_FOUND',
                    'message' => 'Pesan tidak ditemukan pada perangkat ini.',
                ],
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformMessage($message),
        ]);
    }

    public function store(Request $request, MessageDispatcher $dispatcher): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $maxUploadKb = (int) config('wagateway.max_upload_kb', 16384);

        $validated = $request->validate([
            'to' => ['required', 'string', 'max:80'],
            'type' => ['nullable', 'string', Rule::in(['text', 'image', 'document', 'video', 'audio', 'sticker', 'location', 'contact', 'poll'])],
            'text' => ['nullable', 'string', 'max:10000'],
            'media_url' => ['nullable', 'url', 'max:500'],
            'file' => ['nullable', 'file', "max:{$maxUploadKb}"],
            'filename' => ['nullable', 'string', 'max:255'],
            'options' => ['nullable', 'array'],
            'options.typing' => ['nullable', 'boolean'],
            'options.delay_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'reply_message_id' => ['nullable', 'string', 'max:120'],
            'reply_sender' => ['nullable', 'string', 'max:80'],
            'reply_text' => ['nullable', 'string', 'max:2000'],
            'mentions' => ['nullable', 'array'],
            'mentions.*' => ['string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_name' => ['nullable', 'string', 'max:200'],
            'location_address' => ['nullable', 'string', 'max:500'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'vcard' => ['nullable', 'string', 'max:4000'],
            'poll_question' => ['nullable', 'string', 'max:255'],
            'poll_options' => ['nullable', 'array', 'min:2', 'max:12'],
            'poll_options.*' => ['string', 'max:100'],
            'poll_selectable_count' => ['nullable', 'integer', 'min:1', 'max:12'],
            'forward' => ['nullable', 'boolean'],
            'link_preview' => ['nullable', 'boolean'],
            'view_once' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $effectiveType = $validated['type'] ?? (($request->hasFile('file') || ! empty($validated['media_url'])) ? 'document' : 'text');
        if ($effectiveType === 'text' && empty(trim((string) ($validated['text'] ?? '')))) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Field text wajib diisi untuk pengiriman bertipe text.',
                ],
            ], 422);
        }

        if (in_array($effectiveType, ['image', 'document', 'video', 'audio', 'sticker'], true) && ! $request->hasFile('file') && empty($validated['media_url'])) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Field media_url atau file wajib disertakan untuk pengiriman media/dokumen/stiker.',
                ],
            ], 422);
        }

        if ($effectiveType === 'location' && (! isset($validated['latitude']) || ! isset($validated['longitude']))) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Field latitude dan longitude wajib diisi untuk pesan lokasi.',
                ],
            ], 422);
        }

        if ($effectiveType === 'contact' && empty($validated['vcard']) && (empty($validated['contact_name']) || empty($validated['contact_phone']))) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Field contact_name + contact_phone (atau vcard) wajib diisi untuk pesan kontak.',
                ],
            ], 422);
        }

        if ($effectiveType === 'poll' && (empty($validated['poll_question']) && empty($validated['text']) || count($validated['poll_options'] ?? []) < 2)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Field poll_question dan minimal 2 poll_options wajib diisi untuk pesan polling.',
                ],
            ], 422);
        }

        $metadata = is_array($validated['metadata'] ?? null) ? $validated['metadata'] : [];
        if (! empty($validated['reply_message_id'])) {
            $metadata['reply_message_id'] = $validated['reply_message_id'];
        }
        if (! empty($validated['reply_sender'])) {
            $metadata['reply_sender'] = $validated['reply_sender'];
        }
        if (! empty($validated['reply_text'])) {
            $metadata['reply_text'] = $validated['reply_text'];
        }
        if (! empty($validated['mentions'])) {
            $metadata['mentions'] = array_values($validated['mentions']);
        }
        foreach (['latitude', 'longitude', 'location_name', 'location_address', 'contact_name', 'contact_phone', 'vcard', 'poll_question', 'poll_options', 'poll_selectable_count', 'forward', 'link_preview', 'view_once'] as $extraKey) {
            if (array_key_exists($extraKey, $validated) && $validated[$extraKey] !== null) {
                $metadata[$extraKey] = $validated[$extraKey];
            }
        }

        try {
            $message = $dispatcher->queueOutbound($device, [
                'to' => $validated['to'],
                'type' => $effectiveType,
                'text' => $validated['text'] ?? null,
                'media_url' => $validated['media_url'] ?? null,
                'file' => $request->file('file'),
                'filename' => $validated['filename'] ?? null,
                'source' => 'api',
                'options' => $validated['options'] ?? [],
                'metadata' => $metadata !== [] ? $metadata : null,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_RECIPIENT',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'QUOTA_EXCEEDED',
                    'message' => $e->getMessage(),
                ],
            ], 429);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformMessage($message),
        ], 202);
    }

    public function revoke(Request $request, string $id, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $message = $this->findDeviceMessage($device, $id);
        if (! $message || empty($message->wa_message_id)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'MESSAGE_NOT_FOUND',
                    'message' => 'Pesan tidak ditemukan atau belum memiliki wa_message_id.',
                ],
            ], 404);
        }

        try {
            $res = $engine->revokeMessage($device, $message->wa_message_id, $message->phone_number);
            $message->update([
                'is_revoked' => true,
                'revoked_at' => now(),
                'revoked_by' => 'api',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REVOKE_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json(['success' => true, 'data' => $res]);
    }

    public function edit(Request $request, string $id, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:10000'],
        ]);

        $message = $this->findDeviceMessage($device, $id);
        if (! $message || empty($message->wa_message_id)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'MESSAGE_NOT_FOUND',
                    'message' => 'Pesan tidak ditemukan atau belum memiliki wa_message_id.',
                ],
            ], 404);
        }

        try {
            $res = $engine->editMessage($device, $message->wa_message_id, $message->phone_number, $validated['text']);
            $meta = is_array($message->metadata) ? $message->metadata : [];
            $meta['edited'] = true;
            $meta['edited_at'] = now()->toIso8601String();
            $message->update([
                'body' => $validated['text'],
                'metadata' => $meta,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'EDIT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json(['success' => true, 'data' => $res]);
    }

    public function react(Request $request, string $id, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'reaction' => ['present', 'nullable', 'string', 'max:16'],
        ]);

        $message = $this->findDeviceMessage($device, $id);
        if (! $message || empty($message->wa_message_id)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'MESSAGE_NOT_FOUND',
                    'message' => 'Pesan tidak ditemukan atau belum memiliki wa_message_id.',
                ],
            ], 404);
        }

        $emoji = (string) ($validated['reaction'] ?? '');
        try {
            $res = $engine->reactMessage(
                device: $device,
                waMessageId: $message->wa_message_id,
                to: $message->phone_number,
                reaction: $emoji,
                fromMe: $message->direction === 'outbound',
            );
            $meta = is_array($message->metadata) ? $message->metadata : [];
            $reactions = is_array($meta['reactions'] ?? null) ? $meta['reactions'] : [];
            if ($emoji === '') {
                unset($reactions['me']);
            } else {
                $reactions['me'] = $emoji;
            }
            $meta['reactions'] = $reactions;
            $message->update(['metadata' => $meta]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REACT_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json(['success' => true, 'data' => $res]);
    }

    public function markRead(Request $request, WaEngineClient $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'to' => ['required', 'string', 'max:80'],
            'message_ids' => ['required', 'array', 'min:1'],
            'message_ids.*' => ['string', 'max:120'],
            'sender' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $engine->markRead($device, $validated['to'], $validated['message_ids'], $validated['sender'] ?? null);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'MARK_READ_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return response()->json(['success' => true]);
    }

    protected function findDeviceMessage(Device $device, string $id): ?Message
    {
        return Message::query()
            ->where('device_id', $device->id)
            ->where(function ($q) use ($id): void {
                $q->where('id', $id)->orWhere('wa_message_id', $id);
            })
            ->first();
    }

    protected function transformMessage(Message $message): array
    {
        return [
            'id' => $message->id,
            'device_id' => $message->device_id,
            'direction' => $message->direction,
            'to' => $message->direction === 'outbound' ? $message->phone_number : null,
            'from' => $message->direction === 'inbound' ? $message->phone_number : null,
            'type' => $message->type,
            'text' => $message->body,
            'status' => $message->status,
            'wa_message_id' => $message->wa_message_id,
            'error_message' => $message->error_message,
            'metadata' => $message->metadata,
            'timestamps' => [
                'queued_at' => $message->queued_at?->toIso8601String(),
                'sent_at' => $message->sent_at?->toIso8601String(),
                'delivered_at' => $message->delivered_at?->toIso8601String(),
                'read_at' => $message->read_at?->toIso8601String(),
                'failed_at' => $message->failed_at?->toIso8601String(),
            ],
        ];
    }
}
