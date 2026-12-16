<x-filament-panels::page>
    @php
        $apiEndpoint = $this->baseUrl . '/api/v1/messages';
        $token = $this->sampleToken;
    @endphp

    <style>
        .wg-int-wrap {
            --wg-surface: #ffffff;
            --wg-surface-alt: #f8fafc;
            --wg-border: #e2e8f0;
            --wg-text: #0f172a;
            --wg-muted: #64748b;
            --wg-accent: #059669;
            --wg-code-bg: #0f172a;
            --wg-code-text: #e2e8f0;
            display: flex;
            flex-direction: column;
            gap: 20px;
            color: var(--wg-text);
        }
        html.dark .wg-int-wrap {
            --wg-surface: #18181b;
            --wg-surface-alt: #27272a;
            --wg-border: rgba(255, 255, 255, 0.12);
            --wg-text: #f4f4f5;
            --wg-muted: #a1a1aa;
            --wg-accent: #10b981;
            --wg-code-bg: #09090b;
            --wg-code-text: #e4e4e7;
        }
        .wg-int-card {
            background: var(--wg-surface);
            border: 1px solid var(--wg-border);
            border-radius: 12px;
            padding: 20px;
        }
        .wg-int-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-bottom: 14px;
            margin-bottom: 16px;
            border-bottom: 1px solid var(--wg-border);
        }
        .wg-int-tab {
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            background: var(--wg-surface-alt);
            color: var(--wg-muted);
            cursor: pointer;
        }
        .wg-int-tab.active {
            background: var(--wg-accent);
            color: #ffffff;
        }
        .wg-int-pre {
            background: var(--wg-code-bg);
            color: var(--wg-code-text);
            border-radius: 8px;
            padding: 16px;
            font-size: 12px;
            line-height: 1.6;
            overflow-x: auto;
            margin: 0;
        }
    </style>

    <div class="wg-int-wrap">
        <div class="wg-int-card">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 700; margin: 0;">Endpoint &amp; Token Perangkat</h3>
                    <p style="font-size: 13px; color: var(--wg-muted); margin: 4px 0 0;">
                        Pilih perangkat agar seluruh contoh kode otomatis terisi URL &amp; Bearer Token Anda.
                    </p>
                </div>

                @if ($this->devices->isNotEmpty())
                    <select
                        wire:model.live="selectedDeviceId"
                        style="min-width: 240px; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--wg-border); background: var(--wg-surface); color: var(--wg-text); font-size: 13px;"
                    >
                        @foreach ($this->devices as $device)
                            <option value="{{ $device->id }}">
                                {{ $device->name }} ({{ $device->phone_number ?: $device->status }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; margin-top: 16px;">
                <div style="background: var(--wg-surface-alt); border: 1px solid var(--wg-border); border-radius: 8px; padding: 12px;">
                    <div style="font-size: 11px; color: var(--wg-muted); font-weight: 600;">Endpoint Kirim Pesan (POST)</div>
                    <code style="display: block; margin-top: 4px; font-size: 12px; word-break: break-all; color: var(--wg-accent); font-weight: 600;">{{ $apiEndpoint }}</code>
                </div>
                <div style="background: var(--wg-surface-alt); border: 1px solid var(--wg-border); border-radius: 8px; padding: 12px;">
                    <div style="font-size: 11px; color: var(--wg-muted); font-weight: 600;">Header Authorization</div>
                    <code style="display: block; margin-top: 4px; font-size: 12px; word-break: break-all; color: var(--wg-text); font-weight: 600;">Authorization: Bearer {{ $token }}</code>
                </div>
            </div>
        </div>

        <div class="wg-int-card">
            <div class="wg-int-tabs">
                @foreach ([
                    'laravel' => 'Laravel (HTTP Client)',
                    'php' => 'PHP Native (cURL)',
                    'wordpress' => 'WordPress / WooCommerce',
                    'google_form' => 'Google Form (Apps Script)',
                ] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="$set('activeTab', '{{ $tabKey }}')"
                        class="wg-int-tab {{ $activeTab === $tabKey ? 'active' : '' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </div>

            @if ($activeTab === 'laravel')
                <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 8px;">Integrasi di Aplikasi Laravel</h4>
                <p style="font-size: 13px; color: var(--wg-muted); margin: 0 0 12px;">
                    Simpan token di file <code>.env</code> aplikasi Laravel Anda, lalu kirim pesan menggunakan <code>Http::withToken()</code>.
                </p>
                <pre class="wg-int-pre"><code># 1. Tambahkan ke .env aplikasi Laravel Anda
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
                <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 8px;">Integrasi di PHP Native (cURL)</h4>
                <pre class="wg-int-pre"><code>&lt;?php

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
                <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 8px;">Integrasi di WordPress / WooCommerce / Contact Form 7</h4>
                <pre class="wg-int-pre"><code>&lt;?php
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
                <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 8px;">Integrasi Otomatis dari Google Form (Apps Script)</h4>
                <ol style="font-size: 13px; color: var(--wg-muted); padding-left: 18px; margin: 0 0 12px;">
                    <li>Buka Google Sheets hasil respons &rarr; <strong>Ekstensi &rarr; Apps Script</strong>.</li>
                    <li>Tempelkan kode berikut, lalu tambahkan <strong>Trigger</strong> dengan event <strong>On form submit</strong>.</li>
                </ol>
                <pre class="wg-int-pre"><code>function onFormSubmit(e) {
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
        </div>
    </div>
</x-filament-panels::page>
