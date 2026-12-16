<x-filament-panels::page>
    <style>
        .wg-alert-grid {
            --wg-surface: #ffffff;
            --wg-border: #e2e8f0;
            --wg-text: #0f172a;
            --wg-muted: #64748b;
            --wg-accent: #4f46e5;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            align-items: start;
            color: var(--wg-text);
        }
        html.dark .wg-alert-grid {
            --wg-surface: #18181b;
            --wg-border: rgba(255, 255, 255, 0.12);
            --wg-text: #f4f4f5;
            --wg-muted: #a1a1aa;
            --wg-accent: #6366f1;
        }
        .wg-alert-card {
            background: var(--wg-surface);
            border: 1px solid var(--wg-border);
            border-radius: 12px;
            padding: 20px;
        }
        .wg-alert-input {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--wg-border);
            background: var(--wg-surface);
            color: var(--wg-text);
            font-size: 13px;
        }
        @media (max-width: 900px) {
            .wg-alert-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="wg-alert-grid">
        <div class="wg-alert-card">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0;">Konfigurasi Email Alert</h3>
            <p style="font-size: 13px; color: var(--wg-muted); margin: 4px 0 16px;">
                Sistem akan mengirim email otomatis saat WA Engine Node offline/pulih atau saat Queue Worker macet melebihi batas timeout.
            </p>

            <form wire:submit="save" style="display: flex; flex-direction: column; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px;">Email Penerima Alert</label>
                    <input type="email" wire:model="alertEmail" required class="wg-alert-input" placeholder="yodi@uvers.ac.id" />
                    @error('alertEmail') <p style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</p> @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px;">Cooldown Alert (Menit)</label>
                        <input type="number" min="1" max="1440" wire:model="alertCooldownMinutes" class="wg-alert-input" />
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px;">Timeout Heartbeat Worker (Menit)</label>
                        <input type="number" min="1" max="120" wire:model="workerTimeoutMinutes" class="wg-alert-input" />
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                    <input type="checkbox" wire:model="alertEnabled" />
                    <span>Aktifkan notifikasi email otomatis saat Node/Worker bermasalah</span>
                </label>

                <div style="display: flex; flex-wrap: wrap; gap: 10px; padding-top: 6px;">
                    <button type="submit" style="padding: 8px 16px; border-radius: 8px; border: none; background: var(--wg-accent); color: #ffffff; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Simpan Pengaturan
                    </button>
                    <button type="button" wire:click="sendTestEmail" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--wg-border); background: var(--wg-surface); color: var(--wg-text); font-size: 13px; font-weight: 600; cursor: pointer;">
                        Kirim Test Email Alert
                    </button>
                </div>
            </form>
        </div>

        <div class="wg-alert-card">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 14px;">Status Worker &amp; Monitor</h3>
            <div style="display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
                <div>
                    <div style="font-size: 12px; color: var(--wg-muted);">Email Aktif</div>
                    <div style="font-weight: 600;">{{ $alertEmail }}</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--wg-muted);">Status Alert</div>
                    <div style="font-weight: 600; color: {{ $alertEnabled ? '#059669' : 'var(--wg-muted)' }};">
                        {{ $alertEnabled ? 'Aktif' : 'Nonaktif' }}
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--wg-muted);">Heartbeat Worker Terakhir</div>
                    <div style="font-family: monospace; font-size: 12px;">{{ $lastWorkerHeartbeat ?? 'Belum tercatat' }}</div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
