<x-filament-panels::page>
    @php
        $counts = $this->statusCounts;
        $currentTab = $this->activeTab ?: 'all';
        $items = [
            ['key' => 'all', 'code' => 'ALL', 'label' => 'Semua Webhook', 'sub' => 'Seluruh riwayat'],
            ['key' => 'success', 'code' => '2XX', 'label' => 'Sukses', 'sub' => 'Respons HTTP 2xx'],
            ['key' => 'pending', 'code' => 'TRY', 'label' => 'Pending / Retry', 'sub' => 'Sedang dicoba ulang'],
            ['key' => 'failed', 'code' => 'ERR', 'label' => 'Gagal', 'sub' => 'Perlu kirim ulang'],
        ];
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            {{-- LEFT CARD: Status Filter Rail --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink);">Filter Status</div>
                    <div style="display: flex; gap: 6px;">
                        <a href="{{ \App\Filament\App\Pages\ApiDocumentation::getUrl() }}" class="gw-pill-btn" style="flex: 1; font-size: 11.5px; padding: 4px 8px;">REST API</a>
                        <a href="{{ \App\Filament\App\Pages\ChatwootIntegration::getUrl() }}" class="gw-pill-btn" style="flex: 1; font-size: 11.5px; padding: 4px 8px;">Chatwoot</a>
                    </div>
                </div>

                <div class="gw-split-list">
                    @foreach ($items as $item)
                        @php
                            $isActive = $currentTab === $item['key'];
                        @endphp
                        <button
                            type="button"
                            wire:key="wh-tab-{{ $item['key'] }}"
                            wire:click="setTab('{{ $item['key'] }}')"
                            class="gw-split-row {{ $isActive ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar" style="font-size: 9.5px;">{{ $item['code'] }}</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $item['label'] }}</div>
                                <div class="gw-split-row-sub">{{ $item['sub'] }}</div>
                            </div>
                            <span class="gw-split-count">{{ number_format((int) ($counts[$item['key']] ?? 0), 0, ',', '.') }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="gw-split-foot">
                    <span>Signature HMAC-SHA256</span>
                    <a href="{{ \App\Filament\App\Pages\IntegrationGuide::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Kode</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Compact Internally-Scrollable Table --}}
            <section class="gw-split-card gw-split-right">
                <div class="gw-table-host">
                    {{ $this->table }}
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
