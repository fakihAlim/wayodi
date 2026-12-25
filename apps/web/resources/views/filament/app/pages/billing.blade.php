<x-filament-panels::page>
    @php
        $sub = $this->subscription;
        $activePlan = $sub?->plan;
        $limit = $activePlan?->monthly_message_limit;
        $used = (int) ($sub?->messages_used ?? 0);
        $pct = ($limit && $limit > 0) ? min(100, (int) round(($used / $limit) * 100)) : 0;
        $isActive = (bool) $sub?->isCurrentlyActive();
        $watermarkText = (string) config('wagateway.watermark_text', 'Send by wa.yodi.my.id');
        $removeWatermark = (bool) data_get($activePlan?->features, 'remove_watermark', false);
        $hasMedia = (bool) data_get($activePlan?->features, 'media_send', true);
        $hasSheet = (bool) data_get($activePlan?->features, 'autoreply_spreadsheet', false);
        $hasWebhook = (bool) data_get($activePlan?->features, 'webhook', true);
        $hasCheck = (bool) data_get($activePlan?->features, 'number_check', true);
        $hasCsv = (bool) data_get($activePlan?->features, 'csv_import', true);
        $maxDevices = $activePlan?->max_devices;
        $maxAgents = data_get($activePlan?->features, 'max_cs_agents');
        $invoices = $this->invoices;
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid">
            {{-- LEFT CARD: Active Plan Status & Quota --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                        <span style="font-size: 12.5px; font-weight: 700; color: var(--gc-ink);">Status Paket</span>
                        <span class="gw-badge {{ $isActive ? 'gw-badge-ok' : 'gw-badge-warn' }}">
                            {{ strtoupper($sub?->status ?? 'PENDING') }}
                        </span>
                    </div>

                    <div style="padding: 12px; border-radius: 12px; border: 1px solid var(--gc-border); background: var(--gc-muted-bg); display: flex; flex-direction: column; gap: 8px;">
                        <div style="font-size: 18px; font-weight: 800; color: var(--gc-ink); line-height: 1.2;">
                            {{ $activePlan?->name ?? 'Menunggu Verifikasi' }}
                        </div>
                        <div style="font-size: 12px; color: var(--gc-muted); line-height: 1.45;">
                            @if ($sub?->expires_at)
                                Berlaku hingga {{ $sub->expires_at->format('d M Y, H:i') }}
                            @elseif ($isActive)
                                Tanpa batas waktu aktif
                            @else
                                Paket ditetapkan oleh Super Admin setelah verifikasi.
                            @endif
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; margin-top: 2px;">
                            <span style="color: var(--gc-muted);">Kuota bulan ini</span>
                            <strong style="color: var(--gc-ink);">
                                {{ number_format($used, 0, ',', '.') }} / {{ $limit === null ? 'Unlimited' : number_format($limit, 0, ',', '.') }}
                            </strong>
                        </div>
                        @if ($limit !== null)
                            <div style="height: 8px; border-radius: 9999px; background: var(--gc-card); border: 1px solid var(--gc-border); overflow: hidden;">
                                <div style="height: 100%; width: {{ $pct }}%; background: {{ $pct >= 90 ? 'var(--gw-danger)' : 'var(--gc-accent)' }};"></div>
                            </div>
                        @endif
                    </div>

                    <div class="gw-mini-stats" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                        <div class="gw-mini-stat">
                            <div class="gw-mini-stat-val">{{ $maxDevices === null ? 'Unlimited' : $maxDevices }}</div>
                            <div class="gw-mini-stat-lbl">Maks Perangkat</div>
                        </div>
                        <div class="gw-mini-stat">
                            <div class="gw-mini-stat-val">{{ $maxAgents === null ? 'Unlimited' : $maxAgents }}</div>
                            <div class="gw-mini-stat-lbl">Maks CS Agent</div>
                        </div>
                    </div>
                </div>

                <div class="gw-split-list" style="margin-bottom: 10px;">
                    <button
                        type="button"
                        wire:click="$set('activeTab', 'summary')"
                        class="gw-split-row {{ $activeTab === 'summary' ? 'active' : '' }}"
                    >
                        <div class="gw-split-avatar" style="font-size: 11px;">PK</div>
                        <div class="gw-split-row-body">
                            <div class="gw-split-row-title">Ringkasan &amp; Fitur</div>
                            <div class="gw-split-row-sub">Detail paket &amp; perbandingan</div>
                        </div>
                    </button>

                    @if ($invoices->isNotEmpty())
                        <button
                            type="button"
                            wire:click="$set('activeTab', 'invoices')"
                            class="gw-split-row {{ $activeTab === 'invoices' ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar" style="font-size: 11px;">IV</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">Riwayat Invoice</div>
                                <div class="gw-split-row-sub">Transaksi terdahulu</div>
                            </div>
                            <span class="gw-split-count">{{ $invoices->count() }}</span>
                        </button>
                    @endif
                </div>

                <div class="gw-split-foot">
                    <span>Perubahan paket via Admin</span>
                    <a href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Tim CS</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Features, Plan Comparison, or Invoices --}}
            <section class="gw-split-card gw-split-right">
                <header class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">
                            {{ $activeTab === 'invoices' ? 'Riwayat Invoice' : 'Detail Paket & Fitur Aktif' }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">
                            {{ $activeTab === 'invoices' ? 'Daftar tagihan terdahulu pada workspace ini.' : 'Penetapan atau perubahan paket dikelola langsung oleh Super Admin.' }}
                        </div>
                    </div>
                    @if ($activePlan)
                        <span class="gw-badge {{ $removeWatermark ? 'gw-badge-ok' : 'gw-badge-info' }}">
                            {{ $removeWatermark ? 'Tanpa Watermark' : 'Mode Watermark' }}
                        </span>
                    @endif
                </header>

                <div class="gw-split-frame">
                    @if ($activeTab === 'invoices' && $invoices->isNotEmpty())
                        <div style="border: 1px solid var(--gc-border); border-radius: 10px; overflow-x: auto;">
                            <table class="gw-table">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Paket</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invoices as $inv)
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
                                            <td>{{ $inv->created_at?->format('d M Y, H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="gw-banner {{ $removeWatermark ? 'gw-banner-accent' : 'gw-banner-warn' }}">
                            @if (! $activePlan)
                                <strong>Akun belum memiliki paket aktif.</strong> Hubungi Super Admin untuk verifikasi dan pemilihan paket (<code>Unlimited</code> atau <code>Watermark</code>).
                            @elseif ($removeWatermark)
                                <strong>Bebas Watermark:</strong> Semua pesan keluar dari workspace ini dikirim bersih tanpa teks tambahan di bagian akhir.
                            @else
                                <strong>Watermark Aktif:</strong> Setiap pesan keluar otomatis menambahkan <code>{{ $watermarkText }}</code> di bagian akhir. Hubungi Super Admin jika ingin pindah ke paket <strong>Unlimited</strong>.
                            @endif
                        </div>

                        <div>
                            <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink); margin-bottom: 8px;">Fitur Paket Saat Ini</div>
                            <ul class="gw-feature-list">
                                <li class="gw-feature-item {{ $hasMedia ? '' : 'off' }}">{{ $hasMedia ? '✓' : '—' }} Kirim Media &amp; Dokumen</li>
                                <li class="gw-feature-item {{ $hasWebhook ? '' : 'off' }}">{{ $hasWebhook ? '✓' : '—' }} REST API &amp; Webhook</li>
                                <li class="gw-feature-item {{ $hasSheet ? '' : 'off' }}">{{ $hasSheet ? '✓' : '—' }} Autoreply &amp; Google Sheets</li>
                                <li class="gw-feature-item {{ $hasCheck ? '' : 'off' }}">{{ $hasCheck ? '✓' : '—' }} Validasi Nomor WA</li>
                                <li class="gw-feature-item {{ $hasCsv ? '' : 'off' }}">{{ $hasCsv ? '✓' : '—' }} Broadcast &amp; Import CSV</li>
                                <li class="gw-feature-item {{ $removeWatermark ? '' : 'off' }}">{{ $removeWatermark ? '✓' : '—' }} Tanpa Watermark Pesan</li>
                            </ul>
                        </div>

                        <div>
                            <div style="font-size: 12px; font-weight: 700; color: var(--gc-ink); margin-bottom: 8px;">Paket yang Tersedia</div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
                                @foreach ($this->plans as $plan)
                                    @php
                                        $isCurrent = $activePlan && $activePlan->id === $plan->id && $isActive;
                                        $planNoWatermark = (bool) data_get($plan->features, 'remove_watermark', false);
                                    @endphp
                                    <div style="padding: 12px; border-radius: 12px; border: 1px solid {{ $isCurrent ? 'var(--gc-accent)' : 'var(--gc-border)' }}; background: {{ $isCurrent ? 'var(--gc-active)' : 'var(--gc-muted-bg)' }}; display: flex; flex-direction: column; gap: 6px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                            <strong style="font-size: 13.5px; color: var(--gc-ink);">{{ $plan->name }}</strong>
                                            @if ($isCurrent)
                                                <span class="gw-badge gw-badge-info">AKTIF</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 12px; color: var(--gc-muted); line-height: 1.45;">
                                            {{ $plan->description ?: ($planNoWatermark ? 'Tanpa batas pesan dan tanpa watermark.' : 'Pesan otomatis diberi watermark di bagian akhir.') }}
                                        </div>
                                        <div style="font-size: 11.5px; color: var(--gc-ink); margin-top: 2px;">
                                            Perangkat: <strong>{{ $plan->max_devices ?? 'Unlimited' }}</strong> &bull;
                                            Pesan: <strong>{{ $plan->monthly_message_limit === null ? 'Unlimited' : number_format($plan->monthly_message_limit, 0, ',', '.') . '/bln' }}</strong> &bull;
                                            Watermark: <strong>{{ $planNoWatermark ? 'Tidak ada' : 'Ada' }}</strong>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <footer class="gw-split-foot">
                    <span>Sistem penagihan otomatis belum diaktifkan; perubahan paket dilakukan melalui Super Admin.</span>
                    <a href="{{ \App\Filament\App\Pages\SendTestMessage::getUrl() }}" class="gw-pill-btn">Kirim Pesan</a>
                </footer>
            </section>
        </div>
    </div>
</x-filament-panels::page>
