<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Message;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ChatwootService
{
    public function getConfig(Device $device): array
    {
        $raw = SystemSetting::getValue("chatwoot:{$device->id}");
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $cfg = is_array($decoded) ? $decoded : [];

        return [
            'enabled' => (bool) ($cfg['enabled'] ?? false),
            'base_url' => rtrim((string) ($cfg['base_url'] ?? ''), '/'),
            'account_id' => (string) ($cfg['account_id'] ?? ''),
            'inbox_id' => (string) ($cfg['inbox_id'] ?? ''),
            'api_token' => (string) ($cfg['api_token'] ?? ''),
            'webhook_secret' => (string) ($cfg['webhook_secret'] ?? ''),
            'include_outgoing' => (bool) ($cfg['include_outgoing'] ?? true),
        ];
    }

    public function saveConfig(Device $device, array $data): array
    {
        $existing = $this->getConfig($device);
        $secret = trim((string) ($data['webhook_secret'] ?? ''));
        if ($secret === '') {
            $secret = $existing['webhook_secret'] !== '' ? $existing['webhook_secret'] : 'cwsec_' . Str::random(24);
        }

        $config = [
            'enabled' => (bool) ($data['enabled'] ?? false),
            'base_url' => rtrim(trim((string) ($data['base_url'] ?? '')), '/'),
            'account_id' => trim((string) ($data['account_id'] ?? '')),
            'inbox_id' => trim((string) ($data['inbox_id'] ?? '')),
            'api_token' => trim((string) ($data['api_token'] ?? '')),
            'webhook_secret' => $secret,
            'include_outgoing' => (bool) ($data['include_outgoing'] ?? true),
        ];

        SystemSetting::setValue("chatwoot:{$device->id}", json_encode($config));

        return $config;
    }

    public function mirrorMessage(Device $device, Message $message, ?string $contactName = null): void
    {
        $cfg = $this->getConfig($device);
        if (! $cfg['enabled'] || $cfg['base_url'] === '' || $cfg['account_id'] === '' || $cfg['inbox_id'] === '' || $cfg['api_token'] === '') {
            return;
        }
        if ($message->source === 'chatwoot') {
            return;
        }
        if ($message->direction === 'outbound' && ! $cfg['include_outgoing']) {
            return;
        }

        try {
            $phone = $message->phone_number;
            $identifier = str_ends_with($phone, '@g.us') ? $phone : '+' . ltrim($phone, '+');
            $displayName = $contactName ?: $message->sender_name ?: $phone;

            $contactId = $this->findOrCreateContact($cfg, $identifier, $phone, $displayName);
            if (! $contactId) {
                return;
            }

            $conversationId = $this->findOrCreateConversation($cfg, $contactId, $phone);
            if (! $conversationId) {
                return;
            }

            $content = (string) ($message->body ?? '');
            if ($content === '') {
                $content = "[{$message->type}]" . ($message->media_filename ? " {$message->media_filename}" : '');
            }

            $url = "{$cfg['base_url']}/api/v1/accounts/{$cfg['account_id']}/conversations/{$conversationId}/messages";
            Http::withHeaders([
                'api_access_token' => $cfg['api_token'],
            ])->timeout(10)->post($url, [
                'content' => $content,
                'message_type' => $message->direction === 'outbound' ? 'outgoing' : 'incoming',
                'private' => false,
                'content_attributes' => [
                    'external_id' => $message->wa_message_id ?: $message->id,
                    'wa_source' => $message->source,
                ],
            ]);
        } catch (Throwable $e) {
            Log::warning('[chatwoot] mirror failed: ' . $e->getMessage(), [
                'device_id' => $device->id,
                'message_id' => $message->id,
            ]);
        }
    }

    protected function findOrCreateContact(array $cfg, string $identifier, string $phone, string $name): ?int
    {
        $base = "{$cfg['base_url']}/api/v1/accounts/{$cfg['account_id']}";
        $headers = ['api_access_token' => $cfg['api_token']];

        $search = Http::withHeaders($headers)->timeout(10)->get("{$base}/contacts/search", [
            'q' => $identifier,
        ]);
        if ($search->successful()) {
            $firstId = data_get($search->json(), 'payload.0.id');
            if (is_numeric($firstId)) {
                return (int) $firstId;
            }
        }

        $payload = [
            'inbox_id' => (int) $cfg['inbox_id'],
            'name' => $name,
            'identifier' => $identifier,
        ];
        if (! str_ends_with($phone, '@g.us')) {
            $payload['phone_number'] = '+' . ltrim($phone, '+');
        }

        $created = Http::withHeaders($headers)->timeout(10)->post("{$base}/contacts", $payload);
        if ($created->successful()) {
            $id = data_get($created->json(), 'payload.contact.id') ?? data_get($created->json(), 'id');
            return is_numeric($id) ? (int) $id : null;
        }

        return null;
    }

    protected function findOrCreateConversation(array $cfg, int $contactId, string $sourceId): ?int
    {
        $base = "{$cfg['base_url']}/api/v1/accounts/{$cfg['account_id']}";
        $headers = ['api_access_token' => $cfg['api_token']];

        $list = Http::withHeaders($headers)->timeout(10)->get("{$base}/contacts/{$contactId}/conversations");
        if ($list->successful()) {
            $payload = (array) data_get($list->json(), 'payload', []);
            foreach ($payload as $conv) {
                if ((int) ($conv['inbox_id'] ?? 0) === (int) $cfg['inbox_id'] && ($conv['status'] ?? '') !== 'resolved') {
                    return (int) $conv['id'];
                }
            }
        }

        $created = Http::withHeaders($headers)->timeout(10)->post("{$base}/conversations", [
            'source_id' => $sourceId,
            'inbox_id' => (int) $cfg['inbox_id'],
            'contact_id' => $contactId,
            'status' => 'open',
        ]);
        if ($created->successful()) {
            $id = data_get($created->json(), 'id');
            return is_numeric($id) ? (int) $id : null;
        }

        return null;
    }

    public function testConnection(array $cfg): array
    {
        $base = rtrim((string) ($cfg['base_url'] ?? ''), '/');
        $accountId = (string) ($cfg['account_id'] ?? '');
        $token = (string) ($cfg['api_token'] ?? '');

        if ($base === '' || $accountId === '' || $token === '') {
            throw new \InvalidArgumentException('URL Chatwoot, Account ID, dan API Token wajib diisi.');
        }

        $resp = Http::withHeaders(['api_access_token' => $token])
            ->timeout(10)
            ->get("{$base}/api/v1/accounts/{$accountId}/inboxes");

        if (! $resp->successful()) {
            throw new \RuntimeException("Gagal terhubung ke Chatwoot (HTTP {$resp->status()}).");
        }

        return (array) data_get($resp->json(), 'payload', []);
    }
}
