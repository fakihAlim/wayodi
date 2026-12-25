<x-filament-panels::page>
    @php
        $apiEndpoint = $this->baseUrl . '/api/v1/messages';
        $token = $this->sampleToken;
        $tabs = [
            ['key' => 'laravel', 'code' => 'LV', 'label' => 'Laravel', 'sub' => 'HTTP Client Service'],
            ['key' => 'php', 'code' => 'PH', 'label' => 'PHP Native', 'sub' => 'cURL helper'],
            ['key' => 'wordpress', 'code' => 'WP', 'label' => 'WordPress', 'sub' => 'WooCommerce / CF7'],
            ['key' => 'google_form', 'code' => 'GF', 'label' => 'Google Form', 'sub' => 'Apps Script trigger'],
        ];

        $snippets = [
            'laravel' => <<<CODE
# 1. Tambahkan ke .env aplikasi Laravel Anda
WA_GATEWAY_URL="{$apiEndpoint}"
WA_GATEWAY_TOKEN="{$token}"

// 2. app/Services/WaSender.php
<?php

namespace App\\Services;

use Illuminate\\Support\\Facades\\Http;

class WaSender
{
    public static function send(string \$phone, string \$message, ?string \$mediaUrl = null): array
    {
        \$payload = [
            'to' => \$phone,
            'type' => \$mediaUrl ? 'document' : 'text',
            'text' => \$message,
        ];

        if (\$mediaUrl) {
            \$payload['media_url'] = \$mediaUrl;
        }

        \$response = Http::withToken(env('WA_GATEWAY_TOKEN'))
            ->timeout(15)
            ->post(env('WA_GATEWAY_URL', '{$apiEndpoint}'), \$payload);

        return \$response->json() ?? [];
    }
}

// 3. Pemanggilan:
\\App\\Services\\WaSender::send('081234567890', 'Halo, pesanan #INV-101 sudah kami terima!');
CODE,
            'php' => <<<CODE
<?php

function kirimWhatsApp(string \$tujuan, string \$pesan, ?string \$mediaUrl = null): array
{
    \$endpoint = '{$apiEndpoint}';
    \$token    = '{$token}';

    \$payload = [
        'to'   => \$tujuan,
        'type' => \$mediaUrl ? 'document' : 'text',
        'text' => \$pesan,
    ];

    if (\$mediaUrl !== null) {
        \$payload['media_url'] = \$mediaUrl;
    }

    \$ch = curl_init(\$endpoint);
    curl_setopt_array(\$ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . \$token,
        ],
        CURLOPT_POSTFIELDS     => json_encode(\$payload),
    ]);

    \$response = curl_exec(\$ch);
    \$error    = curl_error(\$ch);
    curl_close(\$ch);

    return \$error ? ['success' => false, 'error' => \$error] : (json_decode((string) \$response, true) ?: []);
}
CODE,
            'wordpress' => <<<CODE
<?php
function rimtek_send_whatsapp(\$phone, \$message) {
    return wp_remote_post('{$apiEndpoint}', [
        'timeout' => 15,
        'headers' => [
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer {$token}',
        ],
        'body' => wp_json_encode([
            'to'   => \$phone,
            'type' => 'text',
            'text' => \$message,
        ]),
    ]);
}

add_action('woocommerce_thankyou', function (\$order_id) {
    if (! \$order_id) return;
    \$order = wc_get_order(\$order_id);
    \$phone = \$order->get_billing_phone();
    \$name  = \$order->get_billing_first_name();
    if (\$phone) {
        rimtek_send_whatsapp(\$phone, "Halo {\$name}, pesanan #{\$order_id} telah kami terima!");
    }
});
CODE,
            'google_form' => <<<CODE
function onFormSubmit(e) {
  var responses = e.namedValues;
  var nama  = (responses['Nama'] && responses['Nama'][0]) ? responses['Nama'][0] : 'Pelanggan';
  var nomor = (responses['Nomor WhatsApp'] && responses['Nomor WhatsApp'][0]) ? responses['Nomor WhatsApp'][0] : '';

  if (!nomor) return;

  UrlFetchApp.fetch('{$apiEndpoint}', {
    method: 'post',
    contentType: 'application/json',
    headers: {
      'Authorization': 'Bearer {$token}',
      'Accept': 'application/json'
    },
    payload: JSON.stringify({
      to: String(nomor),
      type: 'text',
      text: 'Halo ' + nama + ', terima kasih telah mengisi formulir kami!'
    }),
    muteHttpExceptions: true
  });
}
CODE,
        ];

        $currentCode = $snippets[$activeTab] ?? $snippets['laravel'];
        $currentTabMeta = collect($tabs)->firstWhere('key', $activeTab) ?? $tabs[0];
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid">
            {{-- LEFT CARD: Device Token + Language Tabs --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12.5px; font-weight: 700; color: var(--gc-ink);">Pilih Perangkat &amp; Token</div>

                    @if ($this->devices->isNotEmpty())
                        <select wire:model.live="selectedDeviceId" class="gw-pill-select" style="width: 100%;">
                            @foreach ($this->devices as $device)
                                <option value="{{ $device->id }}">
                                    {{ $device->name }} ({{ $device->phone_number ?: $device->status }})
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <div class="gw-copy-row" x-data="{ copied: false }">
                        <code title="{{ $apiEndpoint }}">{{ $apiEndpoint }}</code>
                        <button type="button" class="gw-pill-btn" style="padding: 2px 8px; font-size: 10.5px;" @click="navigator.clipboard.writeText(@js($apiEndpoint)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'OK' : 'Salin'"></button>
                    </div>

                    <div class="gw-copy-row" x-data="{ copied: false }">
                        <code title="Bearer {{ $token }}">Bearer {{ $token }}</code>
                        <button type="button" class="gw-pill-btn" style="padding: 2px 8px; font-size: 10.5px;" @click="navigator.clipboard.writeText(@js('Bearer ' . $token)); copied = true; setTimeout(() => copied = false, 1600);" x-text="copied ? 'OK' : 'Salin'"></button>
                    </div>
                </div>

                <div class="gw-split-list" style="margin-bottom: 10px;">
                    @foreach ($tabs as $tab)
                        <button
                            type="button"
                            wire:click="$set('activeTab', '{{ $tab['key'] }}')"
                            class="gw-split-row {{ $activeTab === $tab['key'] ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar" style="font-size: 10.5px;">{{ $tab['code'] }}</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $tab['label'] }}</div>
                                <div class="gw-split-row-sub">{{ $tab['sub'] }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div class="gw-split-foot">
                    <span>Rimtek Whatsapp API</span>
                    <a href="{{ \App\Filament\App\Pages\ApiDocumentation::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">REST API</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Active Code Snippet --}}
            <section class="gw-split-card gw-split-right" x-data="{ copied: false }">
                <header class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">
                            Integrasi {{ $currentTabMeta['label'] }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">
                            {{ $activeTab === 'google_form' ? 'Google Sheets → Ekstensi → Apps Script → Trigger On form submit.' : 'URL dan Bearer Token sudah terisi sesuai perangkat terpilih.' }}
                        </div>
                    </div>

                    <button
                        type="button"
                        class="gw-pill-send"
                        style="padding: 6px 14px; font-size: 12px;"
                        @click="navigator.clipboard.writeText(@js($currentCode)); copied = true; setTimeout(() => copied = false, 1800);"
                        x-text="copied ? 'Tersalin!' : 'Salin Kode'"
                    ></button>
                </header>

                <div class="gw-split-frame" style="padding: 0; background: #0f172a; border-color: #1e293b;">
                    <pre class="gw-code-pre" style="flex: 1; padding: 14px 16px;">{{ $currentCode }}</pre>
                </div>

                <footer class="gw-split-foot">
                    <span>POST {{ $apiEndpoint }}</span>
                    <a href="{{ \App\Filament\App\Resources\WebhookDeliveryResource::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Log Webhook</a>
                </footer>
            </section>
        </div>
    </div>
</x-filament-panels::page>
