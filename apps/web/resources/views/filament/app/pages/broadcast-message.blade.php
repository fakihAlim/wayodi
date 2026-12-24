<x-filament-panels::page>
    @php
        $recipientCount = count($parsedRecipients);
        $sampleRecipient = $parsedRecipients[0] ?? ['name' => 'Budi', 'phone' => '6281234567890'];
        $previewText = str_replace(
            ['{name}', '{phone}', '{nama}', '{nomor}'],
            [$sampleRecipient['name'], $sampleRecipient['phone'], $sampleRecipient['name'], $sampleRecipient['phone']],
            $textBody !== '' ? $textBody : 'Halo {name}, ini contoh pratinjau pesan broadcast Anda.'
        );
        $estSeconds = $recipientCount * max(1, (int) $delayIntervalSec);
        $estLabel = $estSeconds < 60 ? "{$estSeconds} dtk" : ceil($estSeconds / 60) . ' mnt';
        $devicesList = $this->devices;
        $groupsList = $this->groups;
        $selectedDevice = $devicesList->firstWhere('id', $deviceId);
        $csvTemplate = "data:text/csv;charset=utf-8," . rawurlencode("phone,name\n6281234567890,Budi\n6281987654321,Siti\n");
        $stepTitles = [
            1 => 'Daftar Penerima',
            2 => 'Tulis Pesan Template',
            3 => 'Pratinjau & Konfirmasi',
        ];
    @endphp

    <div class="gw-split-root" wire:init="loadGroups">
        <form wire:submit="sendBroadcast" class="gw-split-grid">
            {{-- LEFT CARD: Stepper Rail & Broadcast Settings --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div class="gw-mini-stats">
                        <div class="gw-mini-stat">
                            <div class="gw-mini-stat-val">{{ $recipientCount }}</div>
                            <div class="gw-mini-stat-lbl">Valid</div>
                        </div>
                        <div class="gw-mini-stat">
                            <div class="gw-mini-stat-val">{{ $duplicateCount }}</div>
                            <div class="gw-mini-stat-lbl">Duplikat</div>
                        </div>
                        <div class="gw-mini-stat">
                            <div class="gw-mini-stat-val">~{{ $estLabel }}</div>
                            <div class="gw-mini-stat-lbl">Estimasi</div>
                        </div>
                    </div>

                    <select wire:model.live="deviceId" class="gw-pill-select" style="width: 100%;" required title="Perangkat pengirim">
                        <option value="">-- Pilih Perangkat Pengirim --</option>
                        @foreach ($devicesList as $dev)
                            <option value="{{ $dev->id }}">
                                {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} - {{ strtoupper($dev->status) }})
                            </option>
                        @endforeach
                    </select>

                    <div style="display: grid; grid-template-columns: minmax(0, 1fr) 74px 74px; gap: 6px;">
                        <select wire:model.live="messageType" class="gw-pill-select" title="Tipe pesan">
                            <option value="text">Teks</option>
                            <option value="image">Gambar</option>
                            <option value="document">Dokumen</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                        </select>
                        <input type="number" wire:model.live="delayIntervalSec" min="1" max="300" class="gw-pill-input" style="width: 100%; text-align: center; padding-inline: 6px;" title="Jeda antar pesan (detik)" placeholder="dtk" />
                        <input type="number" wire:model.live="jitterMaxSec" min="0" max="60" class="gw-pill-input" style="width: 100%; text-align: center; padding-inline: 6px;" title="Jitter acak maks (detik)" placeholder="+jtr" />
                    </div>

                    <label class="gw-check-row" style="font-size: 11.5px; color: var(--gc-muted);">
                        <input type="checkbox" wire:model="simulateTyping" />
                        <span>Simulasikan "Sedang mengetik..."</span>
                    </label>
                </div>

                <div class="gw-split-list">
                    <div class="gw-split-group-label">Langkah Broadcast</div>
                    <button type="button" wire:click="goToStep(1)" class="gw-split-row {{ $step === 1 ? 'active' : '' }}">
                        <div class="gw-split-avatar {{ $step > 1 ? 'done' : '' }}">{{ $step > 1 ? '✓' : '1' }}</div>
                        <div class="gw-split-row-body">
                            <div class="gw-split-row-title">Penerima</div>
                            <div class="gw-split-row-sub">{{ $recipientCount > 0 ? $recipientCount . ' nomor siap' : 'Paste atau CSV' }}</div>
                        </div>
                    </button>
                    <button type="button" wire:click="goToStep(2)" class="gw-split-row {{ $step === 2 ? 'active' : '' }}">
                        <div class="gw-split-avatar {{ $step > 2 ? 'done' : '' }}">{{ $step > 2 ? '✓' : '2' }}</div>
                        <div class="gw-split-row-body">
                            <div class="gw-split-row-title">Tulis Pesan</div>
                            <div class="gw-split-row-sub">{{ strtoupper($messageType) }} &bull; jeda {{ max(1, (int) $delayIntervalSec) }} dtk</div>
                        </div>
                    </button>
                    <button type="button" wire:click="goToStep(3)" class="gw-split-row {{ $step === 3 ? 'active' : '' }}">
                        <div class="gw-split-avatar">3</div>
                        <div class="gw-split-row-body">
                            <div class="gw-split-row-title">Pratinjau &amp; Kirim</div>
                            <div class="gw-split-row-sub">Cek &amp; jadwalkan antrean</div>
                        </div>
                    </button>
                </div>

                <div class="gw-split-foot">
                    <a href="{{ $csvTemplate }}" download="template-broadcast.csv" class="gw-pill-btn">Template CSV</a>
                    <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Riwayat</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Active Step Workspace --}}
            <section class="gw-split-card gw-split-right">
                <div class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">
                            Langkah {{ $step }}: {{ $stepTitles[$step] ?? 'Broadcast' }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">
                            @if ($step === 1)
                                Pisahkan nomor dengan <code>;</code>, koma, baris baru, atau unggah CSV (<code>08...</code> &rarr; <code>62...</code>).
                            @elseif ($step === 2)
                                Sisipkan <code>{name}</code> dan <code>{phone}</code> untuk personalisasi tiap penerima.
                            @else
                                Periksa ringkasan dan contoh pesan sebelum masuk antrean anti-ban.
                            @endif
                        </div>
                    </div>

                    @if ($recipientCount > 0)
                        <span class="gw-badge gw-badge-info" style="flex-shrink: 0;">{{ $recipientCount }} penerima siap</span>
                    @endif
                </div>

                @if ($step === 1)
                    <div class="gw-split-toolbar">
                        <div class="gw-segmented" style="padding: 2px;">
                            <button type="button" wire:click="$set('inputMethod', 'paste')" class="gw-seg-btn {{ $inputMethod === 'paste' ? 'active' : '' }}" style="padding: 4px 11px; font-size: 12px;">
                                Paste Nomor (;)
                            </button>
                            <button type="button" wire:click="$set('inputMethod', 'csv')" class="gw-seg-btn {{ $inputMethod === 'csv' ? 'active' : '' }}" style="padding: 4px 11px; font-size: 12px;">
                                Upload CSV
                            </button>
                        </div>

                        @if (! empty($groupsList))
                            <select class="gw-pill-select" style="flex: 1; max-width: 300px;" wire:change="addGroupRecipient($event.target.value); $event.target.value = '';">
                                <option value="">+ Tambah grup WA aktif...</option>
                                @foreach ($groupsList as $g)
                                    <option value="{{ $g['jid'] ?? '' }}">{{ $g['name'] ?? ($g['jid'] ?? '-') }} ({{ $g['participant_count'] ?? 0 }} anggota)</option>
                                @endforeach
                            </select>
                        @endif

                        <button
                            type="button"
                            wire:click="loadGroups(true)"
                            wire:loading.attr="disabled"
                            wire:target="loadGroups"
                            class="gw-pill-btn"
                            style="margin-left: auto;"
                        >
                            <span wire:loading.remove wire:target="loadGroups">&#8635; Grup</span>
                            <span wire:loading wire:target="loadGroups">Memuat...</span>
                        </button>
                    </div>

                    <div class="gw-split-frame">
                        @if ($inputMethod === 'csv')
                            <div style="flex: 1; display: flex; flex-direction: column; justify-content: center; gap: 10px; padding: 16px; border: 1px dashed var(--gc-border-strong); border-radius: 10px; background: var(--gc-muted-bg);">
                                <label class="gw-label">Pilih Berkas CSV Penerima (<code>phone,name</code>)</label>
                                <input type="file" wire:model.live="csvFile" accept=".csv,.txt" class="gw-file" style="max-width: 420px;" />
                                <p class="gw-help">Mendukung pemisah koma (<code>,</code>) atau titik koma (<code>;</code>).</p>
                            </div>
                        @else
                            <textarea
                                wire:model.live.debounce.300ms="rawNumbers"
                                class="gw-fill-textarea"
                                style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px;"
                                placeholder="081234567890; 081987654321; 6285711223344&#10;Atau dengan nama: Budi|081234567890; Siti|081987654321&#10;Mendukung JID grup @g.us"
                            ></textarea>
                        @endif

                        <div class="gw-banner {{ $recipientCount > 0 ? 'gw-banner-accent' : '' }}" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 11px; flex-shrink: 0;">
                            <span>
                                <strong>Total Valid: {{ $recipientCount }}</strong>
                                @if ($duplicateCount > 0)
                                    <span style="opacity: 0.85;">({{ $duplicateCount }} duplikat dibuang)</span>
                                @endif
                            </span>
                            @if ($recipientCount > 0)
                                <span style="font-family: ui-monospace, monospace; font-size: 11.5px;">
                                    Sampel: {{ $sampleRecipient['name'] }} ({{ $sampleRecipient['phone'] }})
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="gw-split-foot">
                        <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" class="gw-pill-btn">Batal</a>
                        <button type="button" wire:click="nextStep" class="gw-pill-send" @disabled($recipientCount === 0 || $deviceId === '')>
                            Lanjut &rarr;
                        </button>
                    </div>
                @elseif ($step === 2)
                    <div class="gw-split-toolbar">
                        <span style="font-size: 12px; color: var(--gc-muted);">Sisipkan variabel:</span>
                        <button type="button" wire:click="insertTag('{name}')" class="gw-tag">{name}</button>
                        <button type="button" wire:click="insertTag('{phone}')" class="gw-tag">{phone}</button>
                        <span style="margin-left: auto; font-size: 11px; color: var(--gc-muted);">Format: *tebal*, _miring_, ~coret~, `kode`</span>
                    </div>

                    <div class="gw-split-frame">
                        @if ($messageType !== 'text')
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px; flex-shrink: 0;">
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <label class="gw-label" style="font-size: 11.5px;">Upload Berkas Media</label>
                                    <input type="file" wire:model="uploadedFile" class="gw-file" style="padding: 0.4rem 0.75rem; font-size: 12px;" />
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <label class="gw-label" style="font-size: 11.5px;">Atau URL Media Publik</label>
                                    <input type="url" wire:model="mediaUrl" class="gw-pill-input" style="padding: 0.48rem 0.85rem; width: 100%;" placeholder="https://domain.com/flyer.png" />
                                </div>
                            </div>
                        @endif

                        <textarea
                            wire:model="textBody"
                            class="gw-fill-textarea"
                            placeholder="Halo Kak {name}, terima kasih sudah menghubungi kami!..."
                        ></textarea>
                    </div>

                    <div class="gw-split-foot">
                        <button type="button" wire:click="prevStep" class="gw-pill-btn">&larr; Kembali</button>
                        <button type="button" wire:click="nextStep" class="gw-pill-send">Pratinjau &rarr;</button>
                    </div>
                @else
                    <div class="gw-split-frame">
                        <div class="gw-stats-row" style="flex-shrink: 0;">
                            <div class="gw-stat-box" style="padding: 8px 12px;">
                                <div class="gw-stat-label">Pengirim</div>
                                <div class="gw-stat-value" style="font-size: 14px;">{{ $selectedDevice?->name ?? '-' }}</div>
                            </div>
                            <div class="gw-stat-box" style="padding: 8px 12px;">
                                <div class="gw-stat-label">Penerima</div>
                                <div class="gw-stat-value" style="font-size: 16px;">{{ $recipientCount }}</div>
                            </div>
                            <div class="gw-stat-box" style="padding: 8px 12px;">
                                <div class="gw-stat-label">Jeda Anti-Ban</div>
                                <div class="gw-stat-value" style="font-size: 16px;">{{ max(1, (int) $delayIntervalSec) }} dtk</div>
                            </div>
                            <div class="gw-stat-box" style="padding: 8px 12px;">
                                <div class="gw-stat-label">Estimasi</div>
                                <div class="gw-stat-value" style="font-size: 16px;">~{{ $estLabel }}</div>
                            </div>
                        </div>

                        <div style="flex: 1; min-height: 0; display: flex; flex-direction: column; gap: 6px;">
                            <span class="gw-label" style="font-size: 12px;">Contoh untuk {{ $sampleRecipient['name'] }} ({{ $sampleRecipient['phone'] }})</span>
                            <div style="flex: 1; min-height: 120px; padding: 14px; border-radius: 10px; background: var(--gc-muted-bg); border: 1px solid var(--gc-border); overflow-y: auto;">
                                <div class="gw-preview-bubble wa-text">{!! \App\Services\WhatsAppFormatter::toHtml($previewText) !!}</div>
                            </div>
                        </div>

                        @if ($selectedDevice && $selectedDevice->status !== 'connected')
                            <div class="gw-banner gw-banner-warn" style="padding: 7px 11px; flex-shrink: 0;">
                                <strong>Perhatian:</strong> Perangkat pengirim berstatus <strong>{{ strtoupper($selectedDevice->status) }}</strong>. Pastikan <strong>CONNECTED</strong> sebelum menjadwalkan.
                            </div>
                        @endif
                    </div>

                    <div class="gw-split-foot">
                        <button type="button" wire:click="prevStep" class="gw-pill-btn">&larr; Ubah Pesan</button>
                        <button type="submit" class="gw-pill-send">
                            Jadwalkan Broadcast ({{ $recipientCount }})
                        </button>
                    </div>
                @endif
            </section>
        </form>
    </div>
</x-filament-panels::page>
