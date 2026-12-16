<x-filament-panels::page>
    @php
        $apiEndpoint = $this->baseUrl . '/api/v1/messages';
        $token = $this->sampleToken;
    @endphp

    <div class="space-y-6">
        {{-- Header & Device Selector --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        Endpoint & Token Perangkat
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Pilih perangkat di bawah ini agar seluruh contoh kode otomatis terisi URL &amp; Bearer Token Anda.
                    </p>
                </div>

                @if ($this->devices->isNotEmpty())
                    <div class="min-w-[260px]">
                        <select
                            wire:model.live="selectedDeviceId"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            @foreach ($this->devices as $device)
                                <option value="{{ $device->id }}">
                                    {{ $device->name }} ({{ $device->phone_number ?: $device->status }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Endpoint Kirim Pesan (POST)</div>
                    <code class="mt-1 block break-all text-xs font-semibold text-primary-600 dark:text-primary-400">{{ $apiEndpoint }}</code>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Header Authorization</div>
                    <code class="mt-1 block break-all text-xs font-semibold text-gray-800 dark:text-gray-200">Authorization: Bearer {{ $token }}</code>
                </div>
            </div>
        </div>

        {{-- Platform Tabs --}}
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap gap-2 border-b border-gray-200 p-4 dark:border-white/10">
                @foreach ([
                    'laravel' => 'Laravel (HTTP Client)',
                    'php' => 'PHP Native (cURL)',
                    'wordpress' => 'WordPress / WooCommerce',
                    'google_form' => 'Google Form (Apps Script)',
                ] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="$set('activeTab', '{{ $tabKey }}')"
                        class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $activeTab === $tabKey ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            <div class="p-6">
                @if ($activeTab === 'laravel')
                    <div class="space-y-4">
                        <h4 class="text-base font-semibold text-gray-900 dark:text-white">Integrasi di Aplikasi Laravel</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Simpan token di file <code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs dark:bg-gray-800">.env</code> aplikasi Laravel Anda, lalu kirim pesan menggunakan <code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs dark:bg-gray-800">Illuminate\Support\Facades\Http</code>.
                        </p>

                        <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs leading-relaxed text-gray-100"><code># 1. Tambahkan ke .env aplikasi Laravel Anda
WA_GATEWAY_URL="{{ $apiEndpoint }}"
WA_GATEWAY_TOKEN="{{ $token }}"

// 2. Contoh Service / Helper di Laravel (app/Services/WaSender.php)
&lt;?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WaSender
{
    public static function send(string $phone, string $message, ?string $mediaUrl = null): array
    {
        $payload = [
            'to' => $phone,
            'type' => $mediaUrl ? 'document' : 'text',
            'text' => $message,
        ];

        if ($mediaUrl) {
            $payload['media_url'] = $mediaUrl;
        }

        $response = Http::withToken(config('services.wa.token', env('WA_GATEWAY_TOKEN')))
            ->timeout(15)
            ->post(env('WA_GATEWAY_URL', '{{ $apiEndpoint }}'), $payload);

        return $response->json() ?? [];
    }
}

// 3. Pemanggilan di Controller / Job:
\App\Services\WaSender::send('081234567890', 'Halo, pesanan #INV-101 sudah kami terima!');</code></pre>
                    </div>
                @elseif ($activeTab === 'php')
                    <div class="space-y-4">
                        <h4 class="text-base font-semibold text-gray-900 dark:text-white">Integrasi di PHP Native (cURL)</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Cocok untuk aplikasi PHP native, CodeIgniter, atau sistem lama tanpa composer tambahan.
                        </p>

                        <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs leading-relaxed text-gray-100"><code>&lt;?php

function kirimWhatsApp(string $tujuan, string $pesan, ?string $mediaUrl = null): array
{
    $endpoint = '{{ $apiEndpoint }}';
    $token    = '{{ $token }}';

    $payload = [
        'to'   => $tujuan,
        'type' => $mediaUrl ? 'document' : 'text',
        'text' => $pesan,
    ];

    if ($mediaUrl !== null) {
        $payload['media_url'] = $mediaUrl;
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
    ]);

    $response = curl_exec($ch);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'error' => $error];
    }

    return json_decode((string) $response, true) ?: [];
}

// Contoh penggunaan:
$hasil = kirimWhatsApp('081234567890', 'Terima kasih telah mendaftar!');
print_r($hasil);</code></pre>
                    </div>
                @elseif ($activeTab === 'wordpress')
                    <div class="space-y-4">
                        <h4 class="text-base font-semibold text-gray-900 dark:text-white">Integrasi di WordPress / WooCommerce / Contact Form 7</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Tempelkan kode berikut di <code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs dark:bg-gray-800">functions.php</code> tema anak (child theme) atau plugin snippet (WPCode) menggunakan <code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs dark:bg-gray-800">wp_remote_post()</code>.
                        </p>

                        <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs leading-relaxed text-gray-100"><code>&lt;?php
// Helper fungsi kirim WA di WordPress
function wayodi_send_whatsapp($phone, $message) {
    return wp_remote_post('{{ $apiEndpoint }}', [
        'timeout' => 15,
        'headers' => [
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer {{ $token }}',
        ],
        'body' => wp_json_encode([
            'to'   => $phone,
            'type' => 'text',
            'text' => $message,
        ]),
    ]);
}

// Contoh 1: Notifikasi otomatis saat ada Order baru di WooCommerce
add_action('woocommerce_thankyou', function ($order_id) {
    if (! $order_id) return;
    $order = wc_get_order($order_id);
    $phone = $order->get_billing_phone();
    $name  = $order->get_billing_first_name();
    $total = wp_strip_all_tags($order->get_formatted_order_total());

    if ($phone) {
        wayodi_send_whatsapp(
            $phone,
            "Halo {$name}, pesanan #{$order_id} sebesar {$total} telah kami terima. Terima kasih!"
        );
    }
});

// Contoh 2: Notifikasi saat Contact Form 7 dikirim
add_action('wpcf7_mail_sent', function ($contact_form) {
    $submission = WPCF7_Submission::get_instance();
    if (! $submission) return;
    $data  = $submission->get_posted_data();
    $phone = $data['your-phone'] ?? '';
    $name  = $data['your-name'] ?? 'Pelanggan';

    if ($phone) {
        wayodi_send_whatsapp($phone, "Halo {$name}, formulir Anda sudah kami terima.");
    }
});</code></pre>
                    </div>
                @elseif ($activeTab === 'google_form')
                    <div class="space-y-4">
                        <h4 class="text-base font-semibold text-gray-900 dark:text-white">Integrasi Otomatis dari Google Form (Google Apps Script)</h4>
                        <ol class="list-decimal space-y-1.5 pl-5 text-sm text-gray-600 dark:text-gray-300">
                            <li>Buka Google Form Anda &rarr; klik ikon titik tiga (&vellip;) &rarr; <strong>Script editor / Editor skrip</strong> (atau melalui Google Sheets hasil respons &rarr; <strong>Ekstensi &rarr; Apps Script</strong>).</li>
                            <li>Tempelkan skrip di bawah ini dan sesuaikan nama kolom pertanyaan (<code class="rounded bg-gray-100 px-1 py-0.5 text-xs dark:bg-gray-800">Nama</code> dan <code class="rounded bg-gray-100 px-1 py-0.5 text-xs dark:bg-gray-800">Nomor WhatsApp</code>).</li>
                            <li>Buka menu <strong>Triggers (Pemicu)</strong> di sebelah kiri &rarr; <strong>Add Trigger</strong> &rarr; pilih fungsi <code class="rounded bg-gray-100 px-1 py-0.5 text-xs dark:bg-gray-800">onFormSubmit</code> &rarr; Event type: <strong>On form submit (Saat formulir dikirim)</strong> &rarr; Save.</li>
                        </ol>

                        <pre class="overflow-x-auto rounded-lg bg-gray-950 p-4 text-xs leading-relaxed text-gray-100"><code>function onFormSubmit(e) {
  var responses = e.namedValues;

  // Sesuaikan nama field persis dengan judul pertanyaan di Google Form / header Sheet
  var nama  = (responses['Nama'] && responses['Nama'][0]) ? responses['Nama'][0] : 'Pelanggan';
  var nomor = (responses['Nomor WhatsApp'] && responses['Nomor WhatsApp'][0]) ? responses['Nomor WhatsApp'][0] : '';

  if (!nomor) {
    Logger.log('Nomor WhatsApp kosong, dilewati.');
    return;
  }

  var url = '{{ $apiEndpoint }}';
  var token = '{{ $token }}';

  var payload = {
    to: String(nomor),
    type: 'text',
    text: 'Halo ' + nama + ', terima kasih telah mengisi formulir kami. Data Anda sudah tercatat!'
  };

  var options = {
    method: 'post',
    contentType: 'application/json',
    headers: {
      'Authorization': 'Bearer ' + token,
      'Accept': 'application/json'
    },
    payload: JSON.stringify(payload),
    muteHttpExceptions: true
  };

  var response = UrlFetchApp.fetch(url, options);
  Logger.log('Status: ' + response.getResponseCode() + ' | Body: ' + response.getContentText());
}</code></pre>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
