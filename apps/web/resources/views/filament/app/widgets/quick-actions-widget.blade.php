<x-filament-widgets::widget>
    <div class="gw-card" style="padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.875rem;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div>
                <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--gw-ink);">Aksi Cepat</h3>
                <p style="margin: 0.15rem 0 0; font-size: 0.78rem; color: var(--gw-ink-muted);">Pintasan ke alur kerja harian yang paling sering dipakai.</p>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                @if ($connectedDevices === 0)
                    <a href="{{ $links['devices'] }}" class="gw-badge gw-badge-warn" style="text-decoration: none; padding: 5px 10px;">
                        {{ $totalDevices === 0 ? 'Belum ada perangkat — tambah sekarang' : 'Semua perangkat offline — tautkan QR' }}
                    </a>
                @endif
                @if ($failedToday > 0)
                    <a href="{{ $links['messages'] }}" class="gw-badge gw-badge-err" style="text-decoration: none; padding: 5px 10px;">
                        {{ $failedToday }} pesan gagal hari ini
                    </a>
                @endif
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <a href="{{ $links['inbox'] }}" class="gw-btn gw-btn-primary" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Buka Shared Inbox</a>
            <a href="{{ $links['send'] }}" class="gw-btn gw-btn-outline" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Kirim Pesan</a>
            <a href="{{ $links['broadcast'] }}" class="gw-btn gw-btn-outline" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Broadcast</a>
            <a href="{{ $links['devices'] }}" class="gw-btn gw-btn-outline" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Tautkan Perangkat</a>
            <a href="{{ $links['contacts'] }}" class="gw-btn gw-btn-outline" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Kelola Kontak</a>
            <a href="{{ $links['guide'] }}" class="gw-btn gw-btn-outline" style="padding: 0.45rem 1rem; font-size: 0.8125rem;">Contoh Kode API</a>
        </div>
    </div>
</x-filament-widgets::widget>
