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
            <x-slot name="heading">1. Kirim Pesan Teks / Media — POST {{ $baseUrl }}/api/v1/messages</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100">curl -X POST "{{ $baseUrl }}/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "081234567890",
    "type": "text",
    "text": "Halo, kode OTP verifikasi Anda adalah 482910.",
    "options": {
      "typing": true,
      "delay_seconds": 0
    },
    "metadata": {
      "reference_id": "OTP-9921"
    }
  }'</pre>
            <p class="mt-3 text-xs text-gray-500">
                Untuk dokumen/gambar: ubah <code>"type"</code> menjadi <code>"document"</code> atau <code>"image"</code> lalu tambahkan <code>"media_url": "https://..."</code> (atau kirim sebagai <code>multipart/form-data</code> dengan field <code>file</code>).
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">2. Cek Status Pengiriman — GET {{ $baseUrl }}/api/v1/messages/{id}</x-slot>
            <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">
                Siklus status: <code>queued</code> &rarr; <code>processing</code> &rarr; <code>sent</code> &rarr; <code>delivered</code> &rarr; <code>read</code> (atau <code>failed</code>).
            </p>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100">curl -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  "{{ $baseUrl }}/api/v1/messages/01JDXK8V2M9Q4R7P6N5T3W1Y0Z"</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">3. Validasi Nomor Aktif WhatsApp — POST {{ $baseUrl }}/api/v1/numbers/check</x-slot>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100">curl -X POST "{{ $baseUrl }}/api/v1/numbers/check" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{"numbers": ["081234567890", "089988776655"]}'</pre>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">4. Verifikasi Keamanan Outbound Webhook (HMAC-SHA256)</x-slot>
            <p class="mb-2 text-sm text-gray-600 dark:text-gray-300">
                Setiap tembakan webhook ke sistem eksternal Anda menyertakan header <code>X-Webhook-Event</code> dan <code>X-Webhook-Signature: sha256=&lt;HMAC&gt;</code>:
            </p>
            <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100">$expected = 'sha256=' . hash_hmac('sha256', file_get_contents('php://input'), $webhookSecret);
if (! hash_equals($expected, $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit('Invalid signature');
}</pre>
        </x-filament::section>
    </div>
</x-filament-panels::page>
