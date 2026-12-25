<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem; align-items: start;">
        <x-filament::section>
            <x-slot name="heading">Konfigurasi Email Alert</x-slot>
            <x-slot name="description">
                Sistem akan mengirim email otomatis saat WA Engine Node offline/pulih atau saat Queue Worker macet melebihi batas timeout.
            </x-slot>

            <form wire:submit="save" style="display: flex; flex-direction: column; gap: 0.875rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Email Penerima Alert</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="email" wire:model="alertEmail" required placeholder="yodi@uvers.ac.id" />
                    </x-filament::input.wrapper>
                    @error('alertEmail') <p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p> @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem;">
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Cooldown Alert (Menit)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" min="1" max="1440" wire:model="alertCooldownMinutes" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Timeout Worker (Menit)</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" min="1" max="120" wire:model="workerTimeoutMinutes" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; cursor: pointer;">
                    <input type="checkbox" wire:model="alertEnabled" />
                    <span>Aktifkan notifikasi email otomatis saat Node/Worker bermasalah</span>
                </label>

                <div style="display: flex; flex-wrap: wrap; gap: 0.625rem; padding-top: 0.25rem;">
                    <x-filament::button type="submit">
                        Simpan Pengaturan
                    </x-filament::button>
                    <x-filament::button type="button" color="gray" wire:click="sendTestEmail">
                        Kirim Test Email Alert
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Status Worker &amp; Monitor</x-slot>

            <div style="display: flex; flex-direction: column; gap: 0.875rem; font-size: 0.8125rem;">
                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">Email Aktif</div>
                    <div style="font-weight: 600;">{{ $alertEmail }}</div>
                </div>
                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">Status Alert</div>
                    <div style="font-weight: 600; color: {{ $alertEnabled ? '#059669' : 'inherit' }};">
                        {{ $alertEnabled ? 'Aktif' : 'Nonaktif' }}
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">Heartbeat Worker Terakhir</div>
                    <div style="font-family: monospace; font-size: 0.75rem;">{{ $lastWorkerHeartbeat ?? 'Belum tercatat' }}</div>
                </div>
                <div style="border-top: 1px solid rgba(148, 163, 184, 0.25); padding-top: 0.75rem;">
                    <div style="font-size: 0.75rem; opacity: 0.7;">Mailer Aktif (.env)</div>
                    <div style="font-weight: 600; color: {{ in_array($activeMailer, ['log', 'array'], true) ? '#d97706' : '#059669' }};">
                        {{ $activeMailer }}
                        @if ($activeMailer === 'smtp' && $mailHost !== '')
                            ({{ $mailHost }}:{{ $mailPort }})
                        @endif
                    </div>
                    <div style="font-size: 0.75rem; opacity: 0.75; margin-top: 2px;">From: {{ $mailFrom ?: '-' }}</div>
                </div>

                @if (in_array($activeMailer, ['log', 'array'], true))
                    <div style="padding: 0.65rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(217, 119, 6, 0.4); background: rgba(254, 243, 199, 0.35); font-size: 0.75rem; line-height: 1.5;">
                        <strong>Perhatian:</strong> <code>MAIL_MAILER={{ $activeMailer }}</code> tidak mengirim email asli (hanya menulis ke <code>storage/logs/laravel.log</code>). Atur SMTP di <code>apps/web/.env</code> VPS lalu jalankan <code>php8.5 artisan optimize</code>.
                    </div>
                @endif

                @if ($lastTestError)
                    <div style="padding: 0.65rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(220, 38, 38, 0.35); background: rgba(254, 226, 226, 0.35); font-size: 0.75rem; color: #dc2626; word-break: break-word;">
                        <strong>Error terakhir:</strong> {{ $lastTestError }}
                    </div>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
