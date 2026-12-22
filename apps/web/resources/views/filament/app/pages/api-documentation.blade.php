<x-filament-panels::page>
    @php
        $baseUrl = rtrim(config('app.url'), '/');
    @endphp

    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Autentikasi REST API v1</x-slot>
            <x-slot name="description">
                Setiap perangkat WhatsApp memiliki API Token unik. Salin token dari menu <strong>Perangkat WhatsApp &rarr; API Token &amp; Secret</strong>.
            </x-slot>

            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-emerald-300">Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA
Accept: application/json
Content-Type: application/json</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">1. Kirim Pesan (Text, Media, Sticker, Location, Contact, Poll) — POST {{ $baseUrl }}/api/v1/messages</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100"># Text / Quoted Reply / Mentions
curl -X POST "{{ $baseUrl }}/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "081234567890",
    "type": "text",
    "text": "Halo @6281234567890, pesanan Anda siap dikirim!",
    "reply_message_id": "3EB0OPTIONAL...",
    "reply_sender": "6281234567890",
    "reply_text": "Pesan yang dibalas",
    "mentions": ["6281234567890"],
    "forward": false,
    "link_preview": true,
    "view_once": false,
    "options": { "typing": true, "delay_seconds": 0 }
  }'

# Location
curl -X POST "{{ $baseUrl }}/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "081234567890",
    "type": "location",
    "latitude": -6.2088,
    "longitude": 106.8456,
    "location_name": "Kantor Pusat",
    "location_address": "Jakarta Pusat"
  }'

# Contact (vCard)
curl -X POST "{{ $baseUrl }}/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "081234567890",
    "type": "contact",
    "contact_name": "CS Utama",
    "contact_phone": "081299998888"
  }'

# Poll
curl -X POST "{{ $baseUrl }}/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "1203630xxxx@g.us",
    "type": "poll",
    "poll_question": "Jadwal meeting minggu ini?",
    "poll_options": ["Senin", "Rabu", "Jumat"],
    "poll_selectable_count": 1
  }'</pre>
            <p class="mt-3 text-xs text-gray-500">
                Untuk <code>image</code>, <code>video</code>, <code>audio</code>, <code>document</code>, atau <code>sticker</code> (WebP): sertakan <code>"media_url": "https://..."</code> atau upload via <code>multipart/form-data</code> field <code>file</code>.
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">2. Aksi Pesan (Reply, Edit, React, Revoke, Mark Read)</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100"># Status pesan
GET  {{ $baseUrl }}/api/v1/messages/{id}

# Edit isi pesan terkirim
POST {{ $baseUrl }}/api/v1/messages/{id}/edit
     { "text": "Teks revisi terbaru" }

# Beri atau hapus reaksi emoji (kosongkan string "" untuk menghapus)
POST {{ $baseUrl }}/api/v1/messages/{id}/react
     { "reaction": "👍" }

# Hapus pesan untuk semua (Revoke)
POST {{ $baseUrl }}/api/v1/messages/{id}/revoke

# Tandai sudah dibaca (Read Receipt)
POST {{ $baseUrl }}/api/v1/messages/read
     { "to": "6281234567890", "message_ids": ["3EB0XXXX"] }</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">3. Perangkat, Validasi Nomor &amp; Foto Profil</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100"># Info perangkat &amp; kuota aktif
GET  {{ $baseUrl }}/api/v1/device

# Paksa sambung ulang sesi perangkat
POST {{ $baseUrl }}/api/v1/device/reconnect

# Cek nomor aktif WhatsApp
POST {{ $baseUrl }}/api/v1/numbers/check
     { "numbers": ["081234567890", "089988776655"] }

# Ambil foto profil (avatar) kontak atau grup
GET  {{ $baseUrl }}/api/v1/contacts/{jid}/avatar</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">4. Manajemen Grup WhatsApp</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100"># Daftar grup aktif
GET    {{ $baseUrl }}/api/v1/groups

# Buat grup baru (nama maks 25 karakter)
POST   {{ $baseUrl }}/api/v1/groups
       { "name": "Tim Penjualan", "participants": ["081234567890", "089988776655"] }

# Detail grup &amp; daftar anggota
GET    {{ $baseUrl }}/api/v1/groups/{group_jid}

# Ubah nama / deskripsi (topic) grup
PATCH  {{ $baseUrl }}/api/v1/groups/{group_jid}
       { "name": "Nama Baru", "topic": "Deskripsi grup" }

# Kelola anggota (action: add | remove | promote | demote)
POST   {{ $baseUrl }}/api/v1/groups/{group_jid}/participants
       { "action": "add", "participants": ["081234567890"] }

# Ambil / reset tautan undangan grup
GET    {{ $baseUrl }}/api/v1/groups/{group_jid}/invite-link?reset=false

# Keluar dari grup
POST   {{ $baseUrl }}/api/v1/groups/{group_jid}/leave

# Gabung ke grup lewat link/kode undangan
POST   {{ $baseUrl }}/api/v1/groups/join
       { "invite_link": "https://chat.whatsapp.com/ABC123..." }

# Pengaturan grup (announce, locked, approval_mode, ephemeral_sec: 0|86400|604800|7776000)
PATCH  {{ $baseUrl }}/api/v1/groups/{group_jid}/settings
       { "announce": true, "locked": true, "approval_mode": false, "ephemeral_sec": 604800 }</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">5. Verifikasi Keamanan Webhook (WhatsApp &amp; Xendit)</x-slot>
            <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">
                Callback pembayaran Xendit diarahkan ke <code>POST {{ $baseUrl }}/api/webhooks/xendit</code> (diverifikasi dengan <code>XENDIT_WEBHOOK_TOKEN</code>).
                Sinkronisasi dua arah Chatwoot tersedia di menu <strong>Integrasi &amp; API &rarr; Integrasi Chatwoot</strong> (<code>POST {{ $baseUrl }}/api/webhooks/chatwoot/{device_id}</code>).
                Outbound webhook WA menyertakan header <code>X-Webhook-Event</code> dan <code>X-Webhook-Signature: sha256=&lt;HMAC&gt;</code>:
            </p>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100">$expected = 'sha256=' . hash_hmac('sha256', file_get_contents('php://input'), $webhookSecret);
if (! hash_equals($expected, $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit('Invalid signature');
}</pre>
        </x-filament::section>
    </div>
</x-filament-panels::page>
