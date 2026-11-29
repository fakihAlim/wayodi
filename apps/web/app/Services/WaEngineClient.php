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

    public function sendMessage(Device $device, array $payload): array
    {
        $node = $this->resolveNode($device);
        $resp = $this->requestForNode($node, 60)->post("/sessions/{$device->id}/messages/send", $payload);

        if (! $resp->successful()) {
            throw new RuntimeException($resp->json('error') ?? 'Pengiriman pesan ke engine WhatsApp gagal.');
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
