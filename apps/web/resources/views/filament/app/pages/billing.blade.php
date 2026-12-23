<x-filament-panels::page>
    @php
        $sub = $this->subscription;
        $activePlan = $sub?->plan;
        $limit = $activePlan?->monthly_message_limit;
        $used = (int) ($sub?->messages_used ?? 0);
        $pct = ($limit && $limit > 0) ? min(100, (int) round(($used / $limit) * 100)) : 0;
        $xenditConfigured = config('wagateway.xendit.secret_key', '') !== '';
    @endphp

    <div class="gw-page gw-page-wide">
        <p class="gw-subtitle">Kelola paket langganan, kuota pesan bulanan, dan riwayat pembayaran Xendit Anda.</p>

        @if (! $xenditConfigured)
            <div class="gw-banner gw-banner-warn">
                <strong>Mode Belum Terkonfigurasi:</strong> Isi <code>XENDIT_SECRET_KEY</code> dan <code>XENDIT_WEBHOOK_TOKEN</code> di file <code>.env</code> server untuk mengaktifkan checkout otomatis Xendit.
            </div>
        @endif

        <div class="gw-card">
            <div class="gw-card-header">
                <div>
                    <h2 class="gw-section-title">Langganan Aktif Saat Ini</h2>
                    <p class="gw-section-desc">
                        Status: <strong>{{ strtoupper($sub?->status ?? 'NONE') }}</strong>
                        @if ($sub?->expires_at)
                            &bull; Berlaku hingga {{ $sub->expires_at->format('d M Y H:i') }}
                        @else
                            &bull; Tanpa batas waktu
                        @endif
                    </p>
                </div>
                <span class="gw-badge {{ $sub?->isCurrentlyActive() ? 'gw-badge-ok' : 'gw-badge-warn' }}">
                    {{ $activePlan?->name ?? 'Belum ada paket' }}
                </span>
            </div>

            <div class="gw-card-body">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem; font-size: 0.875rem;">
                    <span style="color: var(--gw-ink-muted);">Pemakaian Kuota Bulan Ini</span>
                    <strong>{{ number_format($used) }} / {{ $limit === null ? 'Unlimited' : number_format($limit) }} pesan</strong>
                </div>
                @if ($limit !== null)
                    <div style="height: 10px; border-radius: 9999px; background: var(--gw-surface-muted); border: 1px solid var(--gw-border); overflow: hidden;">
                        <div style="height: 100%; width: {{ $pct }}%; background: {{ $pct >= 90 ? 'var(--gw-danger)' : 'var(--gw-accent)' }}; transition: width 0.3s ease;"></div>
                    </div>
                @endif
            </div>
        </div>

        <div class="gw-card">
            <div class="gw-card-header">
                <div>
                    <h2 class="gw-section-title">Pilih Paket Langganan (Text Only)</h2>
                    <p class="gw-section-desc">Pembayaran diproses aman melalui Xendit (QRIS, Virtual Account, E-Wallet, Kartu).</p>
                </div>
            </div>

            <div class="gw-card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    @foreach ($this->plans as $plan)
                        @php
                            $isCurrent = $activePlan && $activePlan->id === $plan->id && $sub?->isCurrentlyActive();
                            $agents = (int) data_get($plan->features, 'max_cs_agents', 0);
                            $hasSheet = (bool) data_get($plan->features, 'autoreply_spreadsheet', false);
                            $noWatermark = (bool) data_get($plan->features, 'remove_watermark', false);
                            $devNotif = (bool) data_get($plan->features, 'device_notification', false);
                        @endphp
                        <div style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.125rem; border-radius: 12px; border: 1px solid {{ $isCurrent ? 'var(--gw-accent)' : 'var(--gw-border)' }}; background: {{ $isCurrent ? 'var(--gw-accent-soft)' : 'var(--gw-surface)' }}; gap: 0.875rem;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                    <span style="font-size: 0.95rem; font-weight: 700;">{{ $plan->name }}</span>
                                    @if ($isCurrent)
                                        <span class="gw-badge gw-badge-info">AKTIF</span>
                                    @endif
                                </div>

                                <div style="font-size: 1.35rem; font-weight: 800; margin: 8px 0; color: var(--gw-ink);">
                                    Rp {{ number_format((int) $plan->price_monthly, 0, ',', '.') }}
                                    <span style="font-size: 0.75rem; font-weight: 500; color: var(--gw-ink-muted);">/bulan</span>
                                </div>

                                <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.8rem; line-height: 1.9; color: var(--gw-ink);">
                                    <li>&#10003; {{ $plan->monthly_message_limit === null ? 'Unlimited' : number_format($plan->monthly_message_limit) }} pesan/bulan</li>
                                    <li>&#10003; Personal, Grup, Jadwal, API</li>
                                    <li style="color: {{ $hasSheet ? 'var(--gw-ink)' : 'var(--gw-ink-muted)' }};">{{ $hasSheet ? '✓' : '—' }} Autoreply Spreadsheet</li>
                                    <li style="color: {{ $noWatermark ? 'var(--gw-ink)' : 'var(--gw-ink-muted)' }};">{{ $noWatermark ? '✓' : '—' }} Hapus Watermark</li>
                                    <li style="color: {{ $devNotif ? 'var(--gw-ink)' : 'var(--gw-ink-muted)' }};">{{ $devNotif ? '✓' : '—' }} Device Notification</li>
                                    <li>&#10003; {{ $agents }} Multi-CS Agent</li>
                                </ul>
                            </div>

                            <button
                                type="button"
                                wire:click="subscribe({{ $plan->id }})"
                                class="gw-btn {{ $isCurrent ? 'gw-btn-outline' : 'gw-btn-primary' }}"
                                style="width: 100%;"
                            >
                                @if ((int) $plan->price_monthly === 0)
                                    {{ $isCurrent ? 'Perbarui Free' : 'Aktifkan Free' }}
                                @else
                                    {{ $isCurrent ? 'Perpanjang' : 'Bayar via Xendit' }}
                                @endif
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="gw-card">
            <div class="gw-card-header">
                <h2 class="gw-section-title">Riwayat Invoice</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="gw-table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Paket</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->invoices as $inv)
                            @php
                                $badgeClass = match ($inv->status) {
                                    'paid' => 'gw-badge-ok',
                                    'pending' => 'gw-badge-warn',
                                    default => 'gw-badge-err',
                                };
                            @endphp
                            <tr>
                                <td style="font-family: ui-monospace, monospace;">{{ $inv->invoice_number }}</td>
                                <td>{{ $inv->plan?->name ?? '-' }}</td>
                                <td>Rp {{ number_format((int) $inv->amount, 0, ',', '.') }}</td>
                                <td><span class="gw-badge {{ $badgeClass }}">{{ strtoupper($inv->status) }}</span></td>
                                <td>{{ $inv->created_at?->format('d M Y H:i') }}</td>
                                <td>
                                    @if ($inv->status === 'pending' && $inv->payment_url)
                                        <a href="{{ $inv->payment_url }}" target="_blank" rel="noopener noreferrer" style="color: var(--gw-accent); font-weight: 600; text-decoration: none;">
                                            Bayar Sekarang &rarr;
                                        </a>
                                    @elseif ($inv->paid_at)
                                        <span style="color: var(--gw-ink-muted); font-size: 0.78rem;">Lunas {{ $inv->paid_at->format('d M H:i') }}</span>
                                    @else
                                        <span style="color: var(--gw-ink-muted);">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 1.5rem; text-align: center; color: var(--gw-ink-muted);">
                                    Belum ada riwayat transaksi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
