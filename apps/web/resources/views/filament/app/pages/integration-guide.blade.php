<x-filament-panels::page>
    @php
        $apiEndpoint = $this->baseUrl . '/api/v1/messages';
        $token = $this->sampleToken;
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <x-filament::section>
            <x-slot name="heading">Endpoint &amp; Token Perangkat</x-slot>
            <x-slot name="description">
                Pilih perangkat agar seluruh contoh kode otomatis terisi URL &amp; Bearer Token Anda.
            </x-slot>

            @if ($this->devices->isNotEmpty())
                <div style="max-width: 340px; margin-bottom: 1rem;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="selectedDeviceId">
                            @foreach ($this->devices as $device)
                                <option value="{{ $device->id }}">
                                    {{ $device->name }} ({{ $device->phone_number ?: $device->status }})
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            @endif

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem;">
                <div style="background: rgba(128, 128, 128, 0.08); border: 1px solid rgba(128, 128, 128, 0.2); border-radius: 0.5rem; padding: 0.75rem;">
                    <div style="font-size: 0.75rem; opacity: 0.75; font-weight: 600;">Endpoint Kirim Pesan (POST)</div>
                    <code style="display: block; margin-top: 4px; font-size: 0.75rem; word-break: break-all; color: #059669; font-weight: 600;">{{ $apiEndpoint }}</code>
                </div>
                <div style="background: rgba(128, 128, 128, 0.08); border: 1px solid rgba(128, 128, 128, 0.2); border-radius: 0.5rem; padding: 0.75rem;">
                    <div style="font-size: 0.75rem; opacity: 0.75; font-weight: 600;">Header Authorization</div>
                    <code style="display: block; margin-top: 4px; font-size: 0.75rem; word-break: break-all; font-weight: 600;">Authorization: Bearer {{ $token }}</code>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; padding-bottom: 0.875rem; margin-bottom: 1rem; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                @foreach ([
                    'laravel' => 'Laravel (HTTP Client)',
                    'php' => 'PHP Native (cURL)',
                    'wordpress' => 'WordPress / WooCommerce',
                    'google_form' => 'Google Form (Apps Script)',
                ] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="$set('activeTab', '{{ $tabKey }}')"
                        style="padding: 0.4375rem 0.875rem; border-radius: 0.5rem; font-size: 0.8125rem; font-weight: 600; border: 1px solid rgba(128, 128, 128, 0.22); cursor: pointer; {{ $activeTab === $tabKey ? 'background: #059669; color: #ffffff; border-color: #059669;' : 'background: rgba(128, 128, 128, 0.1); color: inherit;' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            @if ($activeTab === 'laravel')
                <h4 style="font-size: 0.9375rem; font-weight: 700; margin: 0 0 0.5rem;">Integrasi di Aplikasi Laravel</h4>
                <p style="font-size: 0.8125rem; opacity: 0.8; margin: 0 0 0.75rem;">
                    Simpan token di file <code>.env</code> aplikasi Laravel Anda, lalu kirim pesan menggunakan <code>Http::withToken()</code>.
                </p>
                <pre style="background: #0f172a; color: #e2e8f0; border-radius: 0.5rem; padding: 1rem; font-size: 0.75rem; line-height: 1.6; overflow-x: auto; margin: 0;"><code># 1. Tambahkan ke .env aplikasi Laravel Anda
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

        $response = Http::withToken(env('WA_GATEWAY_TOKEN'))
            ->timeout(15)
            ->post(env('WA_GATEWAY_URL', '{{ $apiEndpoint }}'), $payload);

        return $response->json() ?? [];
    }
}

// 3. Pemanggilan:
\App\Services\WaSender::send('081234567890', 'Halo, pesanan #INV-101 sudah kami terima!');</code></pre>
            @elseif ($activeTab === 'php')
                <h4 style="font-size: 0.9375rem; font-weight: 700; margin: 0 0 0.5rem;">Integrasi di PHP Native (cURL)</h4>
                <pre style="background: #0f172a; color: #e2e8f0; border-radius: 0.5rem; padding: 1rem; font-size: 0.75rem; line-height: 1.6; overflow-x: auto; margin: 0;"><code>&lt;?php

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

    return $error ? ['success' => false, 'error' => $error] : (json_decode((string) $response, true) ?: []);
}</code></pre>
            @elseif ($activeTab === 'wordpress')
                <h4 style="font-size: 0.9375rem; font-weight: 700; margin: 0 0 0.5rem;">Integrasi di WordPress / WooCommerce / Contact Form 7</h4>
                <pre style="background: #0f172a; color: #e2e8f0; border-radius: 0.5rem; padding: 1rem; font-size: 0.75rem; line-height: 1.6; overflow-x: auto; margin: 0;"><code>&lt;?php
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

add_action('woocommerce_thankyou', function ($order_id) {
    if (! $order_id) return;
    $order = wc_get_order($order_id);
    $phone = $order->get_billing_phone();
    $name  = $order->get_billing_first_name();
    if ($phone) {
        wayodi_send_whatsapp($phone, "Halo {$name}, pesanan #{$order_id} telah kami terima!");
    }
});</code></pre>
            @elseif ($activeTab === 'google_form')
                <h4 style="font-size: 0.9375rem; font-weight: 700; margin: 0 0 0.5rem;">Integrasi Otomatis dari Google Form (Apps Script)</h4>
                <ol style="font-size: 0.8125rem; opacity: 0.85; padding-left: 1.25rem; margin: 0 0 0.75rem;">
                    <li>Buka Google Sheets hasil respons &rarr; <strong>Ekstensi &rarr; Apps Script</strong>.</li>
                    <li>Tempelkan kode berikut, lalu tambahkan <strong>Trigger</strong> dengan event <strong>On form submit</strong>.</li>
                </ol>
                <pre style="background: #0f172a; color: #e2e8f0; border-radius: 0.5rem; padding: 1rem; font-size: 0.75rem; line-height: 1.6; overflow-x: auto; margin: 0;"><code>function onFormSubmit(e) {
  var responses = e.namedValues;
  var nama  = (responses['Nama'] && responses['Nama'][0]) ? responses['Nama'][0] : 'Pelanggan';
  var nomor = (responses['Nomor WhatsApp'] && responses['Nomor WhatsApp'][0]) ? responses['Nomor WhatsApp'][0] : '';

  if (!nomor) return;

  UrlFetchApp.fetch('{{ $apiEndpoint }}', {
    method: 'post',
    contentType: 'application/json',
    headers: {
      'Authorization': 'Bearer {{ $token }}',
      'Accept': 'application/json'
    },
    payload: JSON.stringify({
      to: String(nomor),
      type: 'text',
      text: 'Halo ' + nama + ', terima kasih telah mengisi formulir kami!'
    }),
    muteHttpExceptions: true
  });
}</code></pre>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
