<x-filament-panels::page>
    @php
        $sub = $this->subscription;
        $activePlan = $sub?->plan;
        $limit = $activePlan?->monthly_message_limit;
        $used = (int) ($sub?->messages_used ?? 0);
        $pct = ($limit && $limit > 0) ? min(100, (int) round(($used / $limit) * 100)) : 0;
        $xenditConfigured = config('wagateway.xendit.secret_key', '') !== '';
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        @if (! $xenditConfigured)
            <div style="padding: 0.875rem 1rem; border-radius: 0.625rem; border: 1px solid rgba(245, 158, 11, 0.45); background: rgba(245, 158, 11, 0.12); font-size: 0.8125rem;">
                <strong>Mode Belum Terkonfigurasi:</strong> Isi <code>XENDIT_SECRET_KEY</code> dan <code>XENDIT_WEBHOOK_TOKEN</code> di file <code>.env</code> server untuk mengaktifkan checkout otomatis Xendit.
            </div>
        @endif

        <x-filament::section>
            <x-slot name="heading">Langganan Aktif Saat Ini</x-slot>
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                <div>
                    <div style="font-size: 1.25rem; font-weight: 700;">
                        {{ $activePlan?->name ?? 'Belum ada paket aktif' }}
                    </div>
                    <div style="font-size: 0.8125rem; opacity: 0.75; margin-top: 2px;">
                        Status: <strong>{{ strtoupper($sub?->status ?? 'NONE') }}</strong>
                        @if ($sub?->expires_at)
                            &bull; Berlaku hingga {{ $sub->expires_at->format('d M Y H:i') }}
                        @else
                            &bull; Tanpa batas waktu
                        @endif
                    </div>
                </div>

                <div style="min-width: 240px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; margin-bottom: 6px;">
                        <span>Kuota Pesan Bulan Ini</span>
                        <strong>{{ number_format($used) }} / {{ $limit === null ? 'Unlimited' : number_format($limit) }}</strong>
                    </div>
                    @if ($limit !== null)
                        <div style="height: 8px; border-radius: 9999px; background: rgba(128, 128, 128, 0.22); overflow: hidden;">
                            <div style="height: 100%; width: {{ $pct }}%; background: {{ $pct >= 90 ? '#ef4444' : '#00a884' }};"></div>
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Pilih Paket Langganan (Text Only)</x-slot>
            <x-slot name="description">Pembayaran diproses aman melalui Xendit (QRIS, Virtual Account, E-Wallet, Kartu).</x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                @foreach ($this->plans as $plan)
                    @php
                        $isCurrent = $activePlan && $activePlan->id === $plan->id && $sub?->isCurrentlyActive();
                        $agents = (int) data_get($plan->features, 'max_cs_agents', 0);
                        $hasSheet = (bool) data_get($plan->features, 'autoreply_spreadsheet', false);
                        $noWatermark = (bool) data_get($plan->features, 'remove_watermark', false);
                        $devNotif = (bool) data_get($plan->features, 'device_notification', false);
                    @endphp
                    <div style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.125rem; border-radius: 0.75rem; border: 1px solid {{ $isCurrent ? '#00a884' : 'rgba(128, 128, 128, 0.26)' }}; background: {{ $isCurrent ? 'rgba(0, 168, 132, 0.06)' : 'transparent' }}; gap: 0.875rem;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <span style="font-size: 1rem; font-weight: 700;">{{ $plan->name }}</span>
                                @if ($isCurrent)
                                    <span style="font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 9999px; background: #00a884; color: #fff;">AKTIF</span>
                                @endif
                            </div>

                            <div style="font-size: 1.375rem; font-weight: 800; margin: 8px 0;">
                                Rp {{ number_format((int) $plan->price_monthly, 0, ',', '.') }}
                                <span style="font-size: 0.75rem; font-weight: 500; opacity: 0.7;">/bulan</span>
                            </div>

                            <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.8rem; line-height: 1.85; opacity: 0.9;">
                                <li>&#10003; {{ $plan->monthly_message_limit === null ? 'Unlimited' : number_format($plan->monthly_message_limit) }} pesan/bulan</li>
                                <li>&#10003; Personal, Grup, Jadwal, Webhook, API</li>
                                <li>{{ $hasSheet ? '✓' : '✕' }} Autoreply Spreadsheet</li>
                                <li>{{ $noWatermark ? '✓' : '✕' }} Hapus Watermark</li>
                                <li>{{ $devNotif ? '✓' : '✕' }} Device Notification</li>
                                <li>&#10003; {{ $agents }} Multi-CS Agent</li>
                            </ul>
                        </div>

                        <x-filament::button
                            type="button"
                            wire:click="subscribe({{ $plan->id }})"
                            :color="$isCurrent ? 'gray' : 'success'"
                            style="width: 100%;"
                        >
                            @if ((int) $plan->price_monthly === 0)
                                {{ $isCurrent ? 'Perbarui Free' : 'Aktifkan Free' }}
                            @else
                                {{ $isCurrent ? 'Perpanjang via Xendit' : 'Bayar via Xendit' }}
                            @endif
                        </x-filament::button>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Riwayat Invoice</x-slot>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.25); text-align: left;">
                            <th style="padding: 8px;">No. Invoice</th>
                            <th style="padding: 8px;">Paket</th>
                            <th style="padding: 8px;">Nominal</th>
                            <th style="padding: 8px;">Status</th>
                            <th style="padding: 8px;">Tanggal</th>
                            <th style="padding: 8px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->invoices as $inv)
                            <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.14);">
                                <td style="padding: 8px; font-family: monospace;">{{ $inv->invoice_number }}</td>
                                <td style="padding: 8px;">{{ $inv->plan?->name ?? '-' }}</td>
                                <td style="padding: 8px;">Rp {{ number_format((int) $inv->amount, 0, ',', '.') }}</td>
                                <td style="padding: 8px; font-weight: 700;">{{ strtoupper($inv->status) }}</td>
                                <td style="padding: 8px;">{{ $inv->created_at?->format('d M Y H:i') }}</td>
                                <td style="padding: 8px;">
                                    @if ($inv->status === 'pending' && $inv->payment_url)
                                        <a href="{{ $inv->payment_url }}" target="_blank" rel="noopener noreferrer" style="color: #00a884; font-weight: 600; text-decoration: underline;">
                                            Bayar Sekarang
                                        </a>
                                    @elseif ($inv->paid_at)
                                        <span style="opacity: 0.7;">Lunas {{ $inv->paid_at->format('d M H:i') }}</span>
                                    @else
                                        <span style="opacity: 0.5;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 18px; text-align: center; opacity: 0.7;">
                                    Belum ada riwayat transaksi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
