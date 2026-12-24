<x-filament-panels::page>
    @php
        $counts = $this->statusCounts;
        $currentTab = $this->activeTab ?: 'all';
        $items = [
            ['key' => 'all', 'code' => 'ALL', 'label' => 'Semua Pesan', 'sub' => 'Masuk & keluar'],
            ['key' => 'queued', 'code' => 'Q', 'label' => 'Antrean', 'sub' => 'Queued / sending'],
            ['key' => 'sent', 'code' => '✓', 'label' => 'Sent', 'sub' => 'Terkirim ke server'],
            ['key' => 'delivered', 'code' => '✓✓', 'label' => 'Delivered', 'sub' => 'Diterima HP'],
            ['key' => 'read', 'code' => 'R', 'label' => 'Read', 'sub' => 'Sudah dibaca'],
            ['key' => 'failed', 'code' => '!', 'label' => 'Gagal', 'sub' => 'Perlu kirim ulang'],
            ['key' => 'inbound', 'code' => 'IN', 'label' => 'Pesan Masuk', 'sub' => 'Dari pelanggan'],
            ['key' => 'revoked_edited', 'code' => 'DEL', 'label' => 'Dihapus / Diedit', 'sub' => 'Arsip tetap terbaca'],
        ];
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            {{-- LEFT CARD: Compact Status Filter Rail --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink);">Filter Status</div>
                    <div style="display: flex; gap: 6px;">
                        <a href="{{ \App\Filament\App\Pages\SendTestMessage::getUrl() }}" class="gw-pill-btn active" style="flex: 1; font-size: 11.5px; padding: 4px 8px;">+ Manual</a>
                        <a href="{{ \App\Filament\App\Pages\BroadcastMessage::getUrl() }}" class="gw-pill-btn" style="flex: 1; font-size: 11.5px; padding: 4px 8px;">Broadcast</a>
                    </div>
                </div>

                <div class="gw-split-list">
                    @foreach ($items as $item)
                        @php
                            $isActive = $currentTab === $item['key'];
                        @endphp
                        <button
                            type="button"
                            wire:key="tab-{{ $item['key'] }}"
                            wire:click="setTab('{{ $item['key'] }}')"
                            class="gw-split-row {{ $isActive ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar" style="font-size: 10px;">{{ $item['code'] }}</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $item['label'] }}</div>
                                <div class="gw-split-row-sub">{{ $item['sub'] }}</div>
                            </div>
                            <span class="gw-split-count">{{ number_format((int) ($counts[$item['key']] ?? 0), 0, ',', '.') }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="gw-split-foot">
                    <span>Auto refresh 6 dtk</span>
                    <a href="{{ \App\Filament\App\Pages\SharedInbox::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Inbox</a>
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
