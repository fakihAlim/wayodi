<?php

namespace App\Http\Controllers\Api\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\ChatwootService;
use App\Services\MessageDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ChatwootWebhookController extends Controller
{
    public function handle(
        Request $request,
        Device $device,
        ChatwootService $chatwoot,
        MessageDispatcher $dispatcher,
    ): JsonResponse {
        $cfg = $chatwoot->getConfig($device);
        if (! $cfg['enabled']) {
            return response()->json(['success' => true, 'ignored' => 'chatwoot_disabled']);
        }

        if ($cfg['webhook_secret'] !== '') {
            $provided = (string) ($request->query('secret') ?: $request->header('X-Chatwoot-Secret', ''));
            if ($provided === '' || ! hash_equals($cfg['webhook_secret'], $provided)) {
                return response()->json(['success' => false, 'error' => 'Invalid Chatwoot webhook secret'], 401);
            }
        }

        $event = (string) $request->input('event', '');
        $messageType = (string) $request->input('message_type', '');
        $isPrivate = (bool) $request->input('private', false);

        // Only forward public outgoing agent replies created in Chatwoot.
        if ($event !== 'message_created' || $messageType !== 'outgoing' || $isPrivate) {
            return response()->json(['success' => true, 'ignored' => 'not_outgoing_public']);
        }

        // Prevent echo loops when WA Gateway itself mirrored an outgoing message into Chatwoot.
        if (data_get($request->all(), 'content_attributes.wa_source') !== null) {
            return response()->json(['success' => true, 'ignored' => 'echo_skipped']);
        }

        $senderPhone = (string) (
            data_get($request->all(), 'conversation.meta.sender.identifier')
            ?: data_get($request->all(), 'conversation.meta.sender.phone_number')
            ?: data_get($request->all(), 'conversation.contact_inbox.source_id')
            ?: ''
        );

        $content = trim((string) $request->input('content', ''));
        $attachmentUrl = (string) (data_get($request->all(), 'attachments.0.data_url') ?? '');

        if ($senderPhone === '' || ($content === '' && $attachmentUrl === '')) {
            return response()->json(['success' => true, 'ignored' => 'empty_target_or_content']);
        }

        $msgType = 'text';
        if ($attachmentUrl !== '') {
            $fileType = strtolower((string) (data_get($request->all(), 'attachments.0.file_type') ?? ''));
            $msgType = match ($fileType) {
                'image' => 'image',
                'video' => 'video',
                'audio' => 'audio',
                default => 'document',
            };
        }

        try {
            $msg = $dispatcher->queueOutbound($device, [
                'to' => $senderPhone,
                'type' => $msgType,
                'text' => $content !== '' ? $content : null,
                'media_url' => $attachmentUrl !== '' ? $attachmentUrl : null,
                'source' => 'chatwoot',
                'options' => [
                    'typing' => (bool) $device->simulate_typing,
                ],
                'metadata' => [
                    'chatwoot_message_id' => $request->input('id'),
                    'chatwoot_conversation_id' => data_get($request->all(), 'conversation.id'),
                ],
            ]);

            return response()->json([
                'success' => true,
                'message_id' => $msg->id,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
