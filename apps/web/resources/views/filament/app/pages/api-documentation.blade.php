<x-filament-panels::page>
    @php
        $baseUrl = rtrim((string) config('app.url'), '/');
        $sections = [
            ['key' => 'messages', 'code' => '01', 'title' => 'Kirim Pesan', 'sub' => 'Text, media, lokasi, poll'],
            ['key' => 'actions', 'code' => '02', 'title' => 'Aksi Pesan', 'sub' => 'Status, edit, react, revoke'],
            ['key' => 'device', 'code' => '03', 'title' => 'Perangkat & Kontak', 'sub' => 'Info, reconnect, cek nomor'],
            ['key' => 'groups', 'code' => '04', 'title' => 'Manajemen Grup', 'sub' => 'Buat, anggota, invite'],
            ['key' => 'webhook', 'code' => '05', 'title' => 'Webhook & HMAC', 'sub' => 'Validasi signature & Chatwoot'],
        ];
        $authHeader = "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA\nAccept: application/json\nContent-Type: application/json";

        $sendText = <<<CURL
curl -X POST "{$baseUrl}/api/v1/messages" \\
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \\
  -H "Content-Type: application/json" \\
  -d '{
    "to": "081234567890",
    "type": "text",
    "text": "Halo @6281234567890, pesanan Anda siap dikirim!",
    "reply_message_id": "3EB0OPTIONAL...",
    "mentions": ["6281234567890"],
    "link_preview": true,
    "options": { "typing": true, "delay_seconds": 0 }
  }'
CURL;

        $sendSpecial = <<<CURL
# Location
curl -X POST "{$baseUrl}/api/v1/messages" \\
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \\
  -H "Content-Type: application/json" \\
  -d '{ "to": "081234567890", "type": "location", "latitude": -6.2088, "longitude": 106.8456, "location_name": "Kantor Pusat", "location_address": "Jakarta Pusat" }'

# Contact (vCard)
curl -X POST "{$baseUrl}/api/v1/messages" \\
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \\
  -H "Content-Type: application/json" \\
  -d '{ "to": "081234567890", "type": "contact", "contact_name": "CS Utama", "contact_phone": "081299998888" }'

# Poll
curl -X POST "{$baseUrl}/api/v1/messages" \\
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \\
  -H "Content-Type: application/json" \\
  -d '{ "to": "1203630xxxx@g.us", "type": "poll", "poll_question": "Jadwal meeting minggu ini?", "poll_options": ["Senin", "Rabu", "Jumat"], "poll_selectable_count": 1 }'
CURL;

        $actionsSnippet = <<<CURL
# Status pesan
GET  {$baseUrl}/api/v1/messages/{id}

# Edit isi pesan terkirim
POST {$baseUrl}/api/v1/messages/{id}/edit
     { "text": "Teks revisi terbaru" }

# Beri atau hapus reaksi emoji (kosongkan "" untuk hapus)
POST {$baseUrl}/api/v1/messages/{id}/react
     { "reaction": "👍" }

# Hapus pesan untuk semua (Revoke)
POST {$baseUrl}/api/v1/messages/{id}/revoke

# Tandai sudah dibaca (Read Receipt)
POST {$baseUrl}/api/v1/messages/read
     { "to": "6281234567890", "message_ids": ["3EB0XXXX"] }
CURL;

        $deviceSnippet = <<<CURL
# Info perangkat & kuota aktif
GET  {$baseUrl}/api/v1/device

# Paksa sambung ulang sesi perangkat
POST {$baseUrl}/api/v1/device/reconnect

# Cek nomor aktif WhatsApp
POST {$baseUrl}/api/v1/numbers/check
     { "numbers": ["081234567890", "089988776655"] }

# Ambil foto profil (avatar) kontak atau grup
GET  {$baseUrl}/api/v1/contacts/{jid}/avatar
CURL;

        $groupsSnippet = <<<CURL
# Daftar grup aktif
GET    {$baseUrl}/api/v1/groups

# Buat grup baru (nama maks 25 karakter)
POST   {$baseUrl}/api/v1/groups
       { "name": "Tim Penjualan", "participants": ["081234567890", "089988776655"] }

# Detail grup & daftar anggota
GET    {$baseUrl}/api/v1/groups/{group_jid}

# Ubah nama / deskripsi (topic) grup
PATCH  {$baseUrl}/api/v1/groups/{group_jid}
       { "name": "Nama Baru", "topic": "Deskripsi grup" }

# Kelola anggota (action: add | remove | promote | demote)
POST   {$baseUrl}/api/v1/groups/{group_jid}/participants
       { "action": "add", "participants": ["081234567890"] }

# Ambil / reset tautan undangan grup
GET    {$baseUrl}/api/v1/groups/{group_jid}/invite-link?reset=false

# Keluar dari grup / Gabung lewat link
POST   {$baseUrl}/api/v1/groups/{group_jid}/leave
POST   {$baseUrl}/api/v1/groups/join
       { "invite_link": "https://chat.whatsapp.com/ABC123..." }

# Pengaturan grup (ephemeral_sec: 0|86400|604800|7776000)
PATCH  {$baseUrl}/api/v1/groups/{group_jid}/settings
       { "announce": true, "locked": true, "approval_mode": false, "ephemeral_sec": 604800 }
CURL;

        $webhookSnippet = <<<PHP
<?php
// Verifikasi Outbound Webhook WA (HMAC-SHA256)
\$expected = 'sha256=' . hash_hmac('sha256', file_get_contents('php://input'), \$webhookSecret);
if (! hash_equals(\$expected, \$_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit('Invalid signature');
}
PHP;
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            {{-- LEFT CARD: Section Nav & Base URL --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12.5px; font-weight: 700; color: var(--gc-ink);">REST API v1</div>
                    <div class="gw-copy-row" x-data="{ copied: false }">
                        <code>{{ $baseUrl }}/api/v1</code>
                        <button type="button" class="gw-pill-btn" style="padding: 2px 8px; font-size: 10.5px;" @click="navigator.clipboard.writeText(@js($baseUrl . '/api/v1')); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'OK' : 'Salin'"></button>
                    </div>
                </div>

                <div class="gw-split-list" style="margin-bottom: 10px;">
                    @foreach ($sections as $sec)
                        <button
                            type="button"
                            wire:click="$set('activeSection', '{{ $sec['key'] }}')"
                            class="gw-split-row {{ $activeSection === $sec['key'] ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar" style="font-size: 10.5px;">{{ $sec['code'] }}</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $sec['title'] }}</div>
                                <div class="gw-split-row-sub">{{ $sec['sub'] }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div class="gw-split-foot">
                    <span>Siap pakai</span>
                    <a href="{{ \App\Filament\App\Pages\IntegrationGuide::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Contoh Kode</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Selected API Section --}}
            <section class="gw-split-card gw-split-right">
                <header class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">
                            {{ collect($sections)->firstWhere('key', $activeSection)['title'] ?? 'Dokumentasi API' }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">
                            Ambil token unik tiap perangkat di menu <strong>Perangkat WA</strong>.
                        </div>
                    </div>
                    <a href="{{ \App\Filament\App\Resources\DeviceResource::getUrl() }}" class="gw-pill-btn">Perangkat WA</a>
                </header>

                <div class="gw-split-frame">
                    <div class="gw-code-card" x-data="{ copied: false }">
                        <div class="gw-code-head">
                            <span>Header Autentikasi</span>
                            <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($authHeader)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                        </div>
                        <pre class="gw-code-pre" style="color: #7dd3fc;">{{ $authHeader }}</pre>
                    </div>

                    @if ($activeSection === 'messages')
                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>POST /api/v1/messages (Text / Reply / Mentions)</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($sendText)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $sendText }}</pre>
                        </div>

                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>Location, Contact (vCard) &amp; Poll</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($sendSpecial)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $sendSpecial }}</pre>
                        </div>

                        <div class="gw-banner">
                            Untuk <code>image</code>, <code>video</code>, <code>audio</code>, <code>document</code>, atau <code>sticker</code> (WebP): sertakan <code>"media_url": "https://..."</code> atau upload via <code>multipart/form-data</code> field <code>file</code>.
                        </div>
                    @elseif ($activeSection === 'actions')
                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>Status, Edit, React, Revoke &amp; Read Receipt</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($actionsSnippet)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $actionsSnippet }}</pre>
                        </div>
                    @elseif ($activeSection === 'device')
                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>Perangkat, Validasi Nomor &amp; Foto Profil</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($deviceSnippet)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $deviceSnippet }}</pre>
                        </div>
                    @elseif ($activeSection === 'groups')
                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>Manajemen Grup WhatsApp</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($groupsSnippet)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $groupsSnippet }}</pre>
                        </div>
                    @elseif ($activeSection === 'webhook')
                        <div class="gw-banner">
                            Outbound webhook WA menyertakan header <code>X-Webhook-Event</code> dan <code>X-Webhook-Signature: sha256=&lt;HMAC&gt;</code>. Sinkronisasi dua arah Chatwoot menggunakan endpoint <code>POST {{ $baseUrl }}/api/webhooks/chatwoot/{device_id}</code>.
                        </div>
                        <div class="gw-code-card" x-data="{ copied: false }">
                            <div class="gw-code-head">
                                <span>Verifikasi Signature HMAC-SHA256 (PHP)</span>
                                <button type="button" class="gw-code-copy" @click="navigator.clipboard.writeText(@js($webhookSnippet)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                            <pre class="gw-code-pre">{{ $webhookSnippet }}</pre>
                        </div>
                    @endif
                </div>

                <footer class="gw-split-foot">
                    <span>Base URL: {{ $baseUrl }}</span>
                    <a href="{{ \App\Filament\App\Resources\WebhookDeliveryResource::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Log Webhook</a>
                </footer>
            </section>
        </div>
    </div>
</x-filament-panels::page>
