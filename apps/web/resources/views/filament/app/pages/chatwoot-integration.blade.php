<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.25rem;">
        <x-filament::section>
            <x-slot name="heading">Konfigurasi Sinkronisasi Dua Arah Chatwoot</x-slot>
            <x-slot name="description">
                Hubungkan perangkat WhatsApp ke API Channel Inbox di Chatwoot. Pesan masuk &amp; keluar akan diteruskan ke Chatwoot, dan balasan agen Chatwoot otomatis dikirim balik lewat WhatsApp.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">Perangkat WhatsApp</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="deviceId">
                            <option value="">-- Pilih Perangkat --</option>
                            @foreach ($this->devices as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->phone_number ?? '-' }})</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">URL Server Chatwoot</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="url" wire:model="baseUrl" placeholder="https://chat.domainanda.com" />
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">Account ID</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="accountId" placeholder="Contoh: 1" />
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">API Channel Inbox ID</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="inboxId" placeholder="Contoh: 2" />
                    </x-filament::input.wrapper>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px;">API Access Token (Profil Agen/Admin Chatwoot)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="apiToken" placeholder="Masukkan api_access_token Chatwoot..." />
                    </x-filament::input.wrapper>
                </div>

                <div style="grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: 1.5rem;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.875rem;">
                        <input type="checkbox" wire:model="enabled" style="width: 16px; height: 16px;" />
                        <span>Aktifkan sinkronisasi Chatwoot untuk perangkat ini</span>
                    </label>
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.875rem;">
                        <input type="checkbox" wire:model="includeOutgoing" style="width: 16px; height: 16px;" />
                        <span>Teruskan pesan keluar (HP/API) ke Chatwoot</span>
                    </label>
                </div>
            </div>

            <div style="margin-top: 1.25rem; display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: flex-end;">
                <x-filament::button type="button" color="gray" wire:click="testConnection">
                    Tes Koneksi Chatwoot
                </x-filament::button>
                <x-filament::button type="submit" color="success">
                    Simpan Pengaturan
                </x-filament::button>
            </div>
        </x-filament::section>

        @if ($this->webhookUrl !== '')
            <x-filament::section>
                <x-slot name="heading">Webhook URL untuk Diisi di Chatwoot</x-slot>
                <x-slot name="description">
                    Tempel URL ini pada pengaturan <strong>Settings &rarr; Inboxes &rarr; (API Inbox Anda) &rarr; Webhook URL</strong> di Chatwoot agar balasan agen otomatis terkirim ke WhatsApp.
                </x-slot>
                <code style="display: block; padding: 12px 14px; border-radius: 8px; background: #111827; color: #34d399; font-size: 0.8rem; word-break: break-all;">{{ $this->webhookUrl }}</code>
            </x-filament::section>
        @endif
    </form>
</x-filament-panels::page>
