<x-filament-panels::page>
    @php
        $devices = $this->devices;
        $enabledMap = $this->deviceEnabledMap;
        $activeDevice = $devices->firstWhere('id', $deviceId);
        $webhookUrl = $this->webhookUrl;
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid gw-split-grid-narrow">
            {{-- LEFT CARD: Device Picker --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="font-size: 12.5px; font-weight: 700; color: var(--gc-ink);">Perangkat WhatsApp</div>
                    <div style="font-size: 11px; color: var(--gc-muted);">Pilih perangkat untuk atur koneksi Chatwoot.</div>
                </div>

                <div class="gw-split-list" style="margin-bottom: 10px;">
                    @forelse ($devices as $dev)
                        @php
                            $isOn = (bool) ($enabledMap[$dev->id] ?? false);
                            $isSelected = $deviceId === (string) $dev->id;
                        @endphp
                        <button
                            type="button"
                            wire:key="cw-dev-{{ $dev->id }}"
                            wire:click="selectDevice('{{ $dev->id }}')"
                            class="gw-split-row {{ $isSelected ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar {{ $isOn ? 'done' : '' }}" style="font-size: 10px;">
                                {{ $isOn ? 'ON' : 'OFF' }}
                            </div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $dev->name }}</div>
                                <div class="gw-split-row-sub">{{ $dev->phone_number ?: $dev->status }}</div>
                            </div>
                        </button>
                    @empty
                        <div style="padding: 16px; text-align: center; font-size: 12px; color: var(--gc-muted);">
                            Belum ada perangkat.
                        </div>
                    @endforelse
                </div>

                <div class="gw-split-foot">
                    <span>{{ $devices->count() }} perangkat</span>
                    <a href="{{ \App\Filament\App\Resources\DeviceResource::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Kelola</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Chatwoot Config Form --}}
            <form wire:submit="save" class="gw-split-card gw-split-right">
                <header class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">
                            Konfigurasi Chatwoot {{ $activeDevice ? '— ' . $activeDevice->name : '' }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">
                            Sinkronisasi dua arah antara WhatsApp dan API Channel Inbox Chatwoot.
                        </div>
                    </div>
                    <span class="gw-badge {{ $enabled ? 'gw-badge-ok' : 'gw-badge-info' }}">
                        {{ $enabled ? 'AKTIF' : 'NONAKTIF' }}
                    </span>
                </header>

                <div class="gw-split-frame">
                    <div class="gw-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                        <div class="gw-field gw-span-full">
                            <label class="gw-label" style="font-size: 12px;">URL Server Chatwoot</label>
                            <input type="url" wire:model="baseUrl" class="gw-input" style="padding: 8px 11px; font-size: 12.5px;" placeholder="https://chat.domainanda.com" />
                        </div>

                        <div class="gw-field">
                            <label class="gw-label" style="font-size: 12px;">Account ID</label>
                            <input type="text" wire:model="accountId" class="gw-input" style="padding: 8px 11px; font-size: 12.5px;" placeholder="Contoh: 1" />
                        </div>

                        <div class="gw-field">
                            <label class="gw-label" style="font-size: 12px;">API Channel Inbox ID</label>
                            <input type="text" wire:model="inboxId" class="gw-input" style="padding: 8px 11px; font-size: 12.5px;" placeholder="Contoh: 2" />
                        </div>

                        <div class="gw-field gw-span-full">
                            <label class="gw-label" style="font-size: 12px;">API Access Token (Profil Agen/Admin)</label>
                            <input type="password" wire:model="apiToken" class="gw-input" style="padding: 8px 11px; font-size: 12.5px;" placeholder="Masukkan api_access_token Chatwoot..." />
                        </div>

                        <div class="gw-span-full" style="display: flex; flex-wrap: wrap; gap: 14px;">
                            <label class="gw-check-row" style="font-size: 12.5px;">
                                <input type="checkbox" wire:model="enabled" />
                                <span>Aktifkan sinkronisasi untuk perangkat ini</span>
                            </label>
                            <label class="gw-check-row" style="font-size: 12.5px;">
                                <input type="checkbox" wire:model="includeOutgoing" />
                                <span>Teruskan pesan keluar (HP/API) ke Chatwoot</span>
                            </label>
                        </div>
                    </div>

                    @if ($webhookUrl !== '')
                        <div style="margin-top: 6px; padding: 11px 12px; border-radius: 12px; border: 1px solid var(--gc-border); background: var(--gc-muted-bg); display: flex; flex-direction: column; gap: 6px;" x-data="{ copied: false }">
                            <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink);">Webhook URL untuk Chatwoot</div>
                            <div style="font-size: 11.5px; color: var(--gc-muted);">
                                Tempel di <strong>Settings &rarr; Inboxes &rarr; (API Inbox) &rarr; Webhook URL</strong> pada Chatwoot Anda.
                            </div>
                            <div class="gw-copy-row" style="background: var(--gc-card);">
                                <code>{{ $webhookUrl }}</code>
                                <button
                                    type="button"
                                    class="gw-pill-btn"
                                    style="padding: 3px 10px; font-size: 11px;"
                                    @click="navigator.clipboard.writeText(@js($webhookUrl)); copied = true; setTimeout(() => copied = false, 1800);"
                                    x-text="copied ? 'Tersalin!' : 'Salin'"
                                ></button>
                            </div>
                        </div>
                    @endif
                </div>

                <footer class="gw-split-foot">
                    <button type="button" wire:click="testConnection" class="gw-pill-btn">
                        Tes Koneksi
                    </button>
                    <button type="submit" class="gw-pill-send">
                        Simpan Pengaturan
                    </button>
                </footer>
            </form>
        </div>
    </div>
</x-filament-panels::page>
