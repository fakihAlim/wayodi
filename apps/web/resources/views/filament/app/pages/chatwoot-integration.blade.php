<x-filament-panels::page>
    <div class="gw-page">
        <p class="gw-subtitle">
            Hubungkan perangkat WhatsApp ke API Channel Inbox Chatwoot untuk sinkronisasi pesan masuk dan keluar dua arah.
        </p>

        <form wire:submit="save" class="gw-card">
            <div class="gw-card-header">
                <div>
                    <h2 class="gw-section-title">Konfigurasi Koneksi Chatwoot</h2>
                    <p class="gw-section-desc">Setiap perangkat memiliki pengaturan Chatwoot terpisah.</p>
                </div>
                <span class="gw-badge {{ $enabled ? 'gw-badge-ok' : 'gw-badge-info' }}">
                    {{ $enabled ? 'AKTIF' : 'NONAKTIF' }}
                </span>
            </div>

            <div class="gw-card-body">
                <div class="gw-grid">
                    <div class="gw-field">
                        <label class="gw-label">Perangkat WhatsApp</label>
                        <select wire:model.live="deviceId" class="gw-select">
                            <option value="">-- Pilih Perangkat --</option>
                            @foreach ($this->devices as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->phone_number ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="gw-field">
                        <label class="gw-label">URL Server Chatwoot</label>
                        <input type="url" wire:model="baseUrl" class="gw-input" placeholder="https://chat.domainanda.com" />
                    </div>

                    <div class="gw-field">
                        <label class="gw-label">Account ID</label>
                        <input type="text" wire:model="accountId" class="gw-input" placeholder="Contoh: 1" />
                    </div>

                    <div class="gw-field">
                        <label class="gw-label">API Channel Inbox ID</label>
                        <input type="text" wire:model="inboxId" class="gw-input" placeholder="Contoh: 2" />
                    </div>

                    <div class="gw-field gw-span-full">
                        <label class="gw-label">API Access Token (Profil Agen/Admin Chatwoot)</label>
                        <input type="password" wire:model="apiToken" class="gw-input" placeholder="Masukkan api_access_token Chatwoot..." />
                    </div>

                    <div class="gw-span-full" style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                        <label class="gw-check-row">
                            <input type="checkbox" wire:model="enabled" />
                            <span>Aktifkan sinkronisasi Chatwoot untuk perangkat ini</span>
                        </label>
                        <label class="gw-check-row">
                            <input type="checkbox" wire:model="includeOutgoing" />
                            <span>Teruskan pesan keluar (HP/API) ke Chatwoot</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="gw-card-footer">
                <button type="button" wire:click="testConnection" class="gw-btn gw-btn-outline">
                    Tes Koneksi
                </button>
                <button type="submit" class="gw-btn gw-btn-primary">
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        @if ($this->webhookUrl !== '')
            <div class="gw-card">
                <div class="gw-card-header">
                    <div>
                        <h2 class="gw-section-title">Webhook URL untuk Chatwoot</h2>
                        <p class="gw-section-desc">
                            Tempel URL ini di <strong>Settings &rarr; Inboxes &rarr; (API Inbox) &rarr; Webhook URL</strong> pada Chatwoot Anda.
                        </p>
                    </div>
                </div>
                <div class="gw-card-body">
                    <code class="gw-code" style="word-break: break-all;">{{ $this->webhookUrl }}</code>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
