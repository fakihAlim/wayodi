<?php

namespace App\Services;

use App\Models\Device;
use App\Models\WaNode;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WaEngineClient
{
    protected function requestForNode(WaNode $node, int $timeoutSec = 25): PendingRequest
    {
        return Http::baseUrl(rtrim($node->base_url, '/'))
            ->withHeaders([
                'X-Node-Secret' => (string) $node->secret_key,
                'Accept' => 'application/json',
            ])
            ->connectTimeout(min(3, $timeoutSec))
            ->timeout($timeoutSec);
    }

    protected function resolveNode(Device $device): WaNode
    {
        $node = $device->waNode;
        if (! $node) {
            throw new RuntimeException('Perangkat belum memiliki WA Node aktif.');
        }

        return $node;
    }

    public function health(WaNode $node): array
    {
        $resp = $this->requestForNode($node, 8)->get('/health');
        if (! $resp->successful()) {
            throw new RuntimeException('Node tidak merespons (' . $resp->status() . ')');
        }

        return $resp->json() ?? [];
    }

    public function getSession(Device $device): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 10)->get("/sessions/{$device->id}");

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal membaca status sesi WA.');
        }

        return $resp->json('data') ?? [];
    }

    public function connectQr(Device $device): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 15)->post("/sessions/{$device->id}/connect", [
            'mode' => 'qr',
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memulai koneksi QR WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function connectPairingCode(Device $device, string $phoneNumber): array
    {
        $node = $this->resolveNode($device);
        $normalized = PhoneNormalizer::normalize($phoneNumber);
        if ($normalized === null) {
            throw new RuntimeException('Format nomor telepon untuk Pairing Code tidak valid.');
        }

        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/connect", [
            'mode' => 'pair',
            'phone' => $normalized,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal meminta Pairing Code WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function disconnect(Device $device, bool $logout = false): void
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 15)->post("/sessions/{$device->id}/disconnect", [
            'logout' => $logout,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memutuskan sesi perangkat.');
        }
    }

    public function reconnect(Device $device): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 20)->post("/sessions/{$device->id}/reconnect");

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal menghubungkan ulang sesi perangkat.');
        }

        return $resp->json('data') ?? [];
    }

    public function sendMessage(Device $device, array $payload): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 60)->post("/sessions/{$device->id}/messages/send", $payload);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Pengiriman pesan ke engine WhatsApp gagal.');
        }

        return $resp->json('data') ?? [];
    }

    public function revokeMessage(Device $device, string $waMessageId, string $to): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/messages/{$waMessageId}/revoke", [
            'to' => $to,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal menghapus pesan WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function editMessage(Device $device, string $waMessageId, string $to, string $text): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/messages/{$waMessageId}/edit", [
            'to' => $to,
            'text' => $text,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengedit pesan WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function reactMessage(
        Device $device,
        string $waMessageId,
        string $to,
        string $reaction,
        bool $fromMe = false,
        ?string $participant = null,
    ): array {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/messages/{$waMessageId}/react", [
            'to' => $to,
            'reaction' => $reaction,
            'from_me' => $fromMe,
            'participant' => (string) ($participant ?? ''),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengirim reaksi pesan WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function markRead(
        Device $device,
        string $to,
        array $messageIds,
        ?string $sender = null,
        int $timeoutSec = 20,
    ): void {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, $timeoutSec)->post("/sessions/{$device->id}/messages/read", [
            'to' => $to,
            'message_ids' => array_values($messageIds),
            'sender' => (string) ($sender ?? ''),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal menandai pesan sebagai dibaca.');
        }
    }

    public function listGroups(Device $device, int $timeoutSec = 25): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, $timeoutSec)->get("/sessions/{$device->id}/groups");

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengambil daftar grup WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function getGroupDetail(Device $device, string $groupJid): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 20)->get("/sessions/{$device->id}/groups/" . rawurlencode($groupJid));

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengambil detail grup WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function createGroup(Device $device, string $name, array $participants): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/groups", [
            'name' => $name,
            'participants' => array_values($participants),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal membuat grup WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function updateGroupInfo(Device $device, string $groupJid, ?string $name = null, ?string $topic = null): void
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->patch("/sessions/{$device->id}/groups/" . rawurlencode($groupJid), [
            'name' => (string) ($name ?? ''),
            'topic' => (string) ($topic ?? ''),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memperbarui info grup WhatsApp.');
        }
    }

    public function updateGroupParticipants(Device $device, string $groupJid, string $action, array $participants): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/groups/" . rawurlencode($groupJid) . '/participants', [
            'action' => $action,
            'participants' => array_values($participants),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memperbarui anggota grup WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function getGroupInviteLink(Device $device, string $groupJid, bool $reset = false): string
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 20)->get("/sessions/{$device->id}/groups/" . rawurlencode($groupJid) . '/invite-link', [
            'reset' => $reset ? 'true' : 'false',
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengambil tautan undangan grup.');
        }

        return (string) ($resp->json('data.invite_link') ?? '');
    }

    public function leaveGroup(Device $device, string $groupJid): void
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 20)->post("/sessions/{$device->id}/groups/" . rawurlencode($groupJid) . '/leave');

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal keluar dari grup WhatsApp.');
        }
    }

    public function joinGroup(Device $device, string $inviteLinkOrCode): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/groups/join", [
            'invite_link' => $inviteLinkOrCode,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal bergabung ke grup WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function updateGroupSettings(Device $device, string $groupJid, array $settings): void
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->patch("/sessions/{$device->id}/groups/" . rawurlencode($groupJid) . '/settings', $settings);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memperbarui pengaturan grup WhatsApp.');
        }
    }

    public function fetchMediaStream(Device $device, string $mediaId)
    {
        $node = $this->resolveNode($device);

        return $this->requestForNode($node, 60)
            ->withOptions(['stream' => true])
            ->get("/sessions/{$device->id}/media/" . rawurlencode($mediaId));
    }

    public function getAvatar(Device $device, string $jid): array
    {
        $node = $this->resolveNode($device);
        $encoded = rawurlencode($jid);
        $resp = $this->requestForNode($node, 15)->get("/sessions/{$device->id}/contacts/{$encoded}/avatar");

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengambil foto profil WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function listContacts(Device $device, bool $savedOnly = true): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->get("/sessions/{$device->id}/contacts", [
            'saved_only' => $savedOnly ? 'true' : 'false',
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal mengambil kontak phonebook dari WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function saveContact(Device $device, string $phone, string $name): array
    {
        $node = $this->resolveNode($device);
        $normalized = PhoneNormalizer::normalize($phone);
        if ($normalized === null) {
            throw new RuntimeException('Format nomor kontak tidak valid.');
        }

        $resp = $this->requestForNode($node, 15)->post("/sessions/{$device->id}/contacts", [
            'phone' => $normalized,
            'name' => trim($name),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal menyimpan kontak ke engine WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function syncAutoDownloadTargets(Device $device, array $chats, int $timeoutSec = 8): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, $timeoutSec)->put("/sessions/{$device->id}/auto-download", [
            'chats' => array_values($chats),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal menyinkronkan daftar auto-download media.');
        }

        return $resp->json('data') ?? [];
    }

    public function requestChatHistory(
        Device $device,
        string $chatJid,
        string $anchorMessageId,
        bool $anchorIsFromMe,
        int $anchorTimestamp,
        int $count = 50,
    ): array {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 25)->post("/sessions/{$device->id}/chats/history", [
            'chat_jid' => $chatJid,
            'count' => max(1, min(500, $count)),
            'anchor_message_id' => $anchorMessageId,
            'anchor_is_from_me' => $anchorIsFromMe,
            'anchor_timestamp' => $anchorTimestamp,
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal meminta riwayat pesan ke WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }

    public function checkNumbers(Device $device, array $numbers): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 30)->post("/sessions/{$device->id}/numbers/check", [
            'numbers' => array_values($numbers),
        ]);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Gagal memvalidasi nomor WhatsApp.');
        }

        return $resp->json('data') ?? [];
    }
}
