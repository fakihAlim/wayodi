<x-filament-panels::page>
    @php
        $counts = $this->campaignCounts;
        $currentTab = $this->activeTab ?: 'all';
        $items = [
            ['key' => 'all', 'code' => 'ALL', 'label' => 'Semua Campaign', 'sub' => 'Blast & terjadwal'],
            ['key' => 'processing', 'code' => 'RUN', 'label' => 'Berjalan', 'sub' => 'Sedang diproses'],
            ['key' => 'scheduled', 'code' => 'SCH', 'label' => 'Terjadwal', 'sub' => 'Menunggu jam kirim'],
            ['key' => 'paused', 'code' => 'PAU', 'label' => 'Dijeda', 'sub' => 'Bisa dilanjutkan'],
            ['key' => 'draft', 'code' => 'DRF', 'label' => 'Draft', 'sub' => 'Belum dijalankan'],
            ['key' => 'completed', 'code' => 'OK', 'label' => 'Selesai', 'sub' => 'Semua terkirim'],
            ['key' => 'failed', 'code' => '!', 'label' => 'Gagal / Batal', 'sub' => 'Perlu diperiksa'],
        ];
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink);">Status Campaign</div>
                    <a href="{{ \App\Filament\App\Pages\BroadcastMessage::getUrl() }}" class="gw-pill-btn active" style="font-size: 11.5px; padding: 4px 10px;">+ Wizard Broadcast</a>
                </div>

                <div class="gw-split-list">
                    @foreach ($items as $item)
                        <button
                            type="button"
                            wire:key="cmptab-{{ $item['key'] }}"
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
                    <span>Antrean wa-broadcast</span>
                    <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Riwayat</a>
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
