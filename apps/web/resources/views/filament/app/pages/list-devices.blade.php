<x-filament-panels::page>
    @php
        $counts = $this->deviceCounts;
        $currentTab = $this->activeTab ?: 'all';
        $items = [
            ['key' => 'all', 'code' => 'ALL', 'label' => 'Semua Perangkat', 'sub' => 'Seluruh nomor WA'],
            ['key' => 'connected', 'code' => 'ON', 'label' => 'Terhubung', 'sub' => 'Siap kirim & terima'],
            ['key' => 'waiting', 'code' => 'QR', 'label' => 'Menunggu', 'sub' => 'QR / Pairing / Sync'],
            ['key' => 'offline', 'code' => 'OFF', 'label' => 'Terputus / Logout', 'sub' => 'Perlu tautkan ulang'],
        ];
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink);">Status Koneksi</div>
                </div>

                <div class="gw-split-list">
                    @foreach ($items as $item)
                        <button
                            type="button"
                            wire:key="dtab-{{ $item['key'] }}"
                            wire:click="setTab('{{ $item['key'] }}')"
                            class="gw-split-row {{ $currentTab === $item['key'] ? 'active' : '' }}"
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
                    <span>Auto refresh 5 dtk</span>
                    <a href="{{ \App\Filament\App\Pages\SharedInbox::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Inbox</a>
                </div>
            </aside>

            <section class="gw-split-card gw-split-right">
                <div class="gw-table-host">
                    {{ $this->table }}
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
