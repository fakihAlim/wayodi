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
        $estLabel = $estSeconds < 60 ? "{$estSeconds} detik" : ceil($estSeconds / 60) . ' menit';
        $selectedDevice = $this->devices->firstWhere('id', $deviceId);
        $csvTemplate = "data:text/csv;charset=utf-8," . rawurlencode("phone,name\n6281234567890,Budi\n6281987654321,Siti\n");
    @endphp

    <div class="gw-page" wire:init="loadGroups">
        <p class="gw-subtitle">
            Kirim pesan terpersonalisasi ke banyak penerima secara bertahap dengan jeda anti-ban.
        </p>

        <form wire:submit="sendBroadcast" class="gw-card">
            {{-- Stepper Header (matching GOWA Create Blast) --}}
            <div class="gw-card-header">
                <div class="gw-stepper">
                    <button type="button" wire:click="goToStep(1)" class="gw-step {{ $step === 1 ? 'active' : ($step > 1 ? 'done' : '') }}">
                        <span class="gw-step-num">{{ $step > 1 ? '✓' : '1' }}</span>
                        <span>Penerima</span>
                    </button>
                    <button type="button" wire:click="goToStep(2)" class="gw-step {{ $step === 2 ? 'active' : ($step > 2 ? 'done' : '') }}">
                        <span class="gw-step-num">{{ $step > 2 ? '✓' : '2' }}</span>
                        <span>Tulis Pesan</span>
                    </button>
                    <button type="button" wire:click="goToStep(3)" class="gw-step {{ $step === 3 ? 'active' : '' }}">
                        <span class="gw-step-num">3</span>
                        <span>Pratinjau</span>
                    </button>
                </div>

                @if ($recipientCount > 0)
                    <span class="gw-badge gw-badge-info">{{ $recipientCount }} penerima siap</span>
                @endif
            </div>

            {{-- STEP 1: PENERIMA --}}
            @if ($step === 1)
                <div class="gw-card-body">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                        <div style="max-width: 560px;">
                            <h2 class="gw-section-title">Daftar Penerima</h2>
                            <p class="gw-section-desc">
                                Gunakan berkas CSV (pemisah koma atau titik koma) atau tempel langsung daftar nomor dipisah tanda <code>;</code>, koma, atau baris baru. Nomor diawali <code>08...</code> otomatis dinormalisasi ke <code>62...</code>.
                            </p>
                        </div>

                        <a href="{{ $csvTemplate }}" download="template-broadcast.csv" class="gw-btn gw-btn-outline">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <span>Download Template CSV</span>
                        </a>
                    </div>

                    <div class="gw-grid">
                        <div class="gw-field">
                            <label class="gw-label">Perangkat Pengirim <span class="gw-req">*</span></label>
                            <select wire:model.live="deviceId" class="gw-select" required>
                                <option value="">-- Pilih Perangkat Pengirim --</option>
                                @foreach ($this->devices as $dev)
                                    <option value="{{ $dev->id }}">
                                        {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} — {{ strtoupper($dev->status) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="gw-field">
                            <label class="gw-label">Metode Input Penerima</label>
                            <div>
                                <div class="gw-segmented">
                                    <button type="button" wire:click="$set('inputMethod', 'paste')" class="gw-seg-btn {{ $inputMethod === 'paste' ? 'active' : '' }}">
                                        Paste Nomor (;)
                                    </button>
                                    <button type="button" wire:click="$set('inputMethod', 'csv')" class="gw-seg-btn {{ $inputMethod === 'csv' ? 'active' : '' }}">
                                        Upload CSV
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if (! empty($this->groups))
                        <div class="gw-field">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                <label class="gw-label">Tambah Cepat Grup WhatsApp Aktif (Opsional)</label>
                                <button
                                    type="button"
                                    wire:click="loadGroups(true)"
                                    wire:loading.attr="disabled"
                                    wire:target="loadGroups"
                                    class="gw-tag"
                                    style="cursor: pointer;"
                                >
                                    <span wire:loading.remove wire:target="loadGroups">↻ Muat ulang</span>
                                    <span wire:loading wire:target="loadGroups">Memuat...</span>
                                </button>
                            </div>
                            <select class="gw-select" wire:change="addGroupRecipient($event.target.value); $event.target.value = '';">
                                <option value="">-- Pilih Grup untuk Ditambahkan ke Daftar Tujuan --</option>
                                @foreach ($this->groups as $g)
                                    <option value="{{ $g['jid'] ?? '' }}">{{ $g['name'] ?? ($g['jid'] ?? '-') }} ({{ $g['participant_count'] ?? 0 }} anggota)</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($inputMethod === 'csv')
                        <div class="gw-field">
                            <label class="gw-label">Berkas CSV Penerima</label>
                            <input type="file" wire:model.live="csvFile" accept=".csv,.txt" class="gw-file" />
                            <p class="gw-help">Format kolom: <code>phone,name</code> — pemisah koma (<code>,</code>) atau titik koma (<code>;</code>).</p>
                        </div>
                    @else
                        <div class="gw-field">
                            <label class="gw-label">Daftar Nomor Tujuan</label>
                            <textarea
                                wire:model.live.debounce.300ms="rawNumbers"
                                rows="5"
                                class="gw-textarea"
                                style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.83rem;"
                                placeholder="081234567890; 081987654321; 6285711223344&#10;Atau dengan nama: Budi|081234567890; Siti|081987654321"
                            ></textarea>
                            <p class="gw-help">Format didukung: <code>Nomor; Nomor</code> atau <code>Nama|Nomor; Nama|Nomor</code> atau JID grup <code>@g.us</code>.</p>
                        </div>
                    @endif

                    <div class="gw-banner {{ $recipientCount > 0 ? 'gw-banner-accent' : '' }}" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <div>
                            <strong>Total Nomor Valid: {{ $recipientCount }} penerima</strong>
                            @if ($duplicateCount > 0)
                                <span style="margin-left: 8px; opacity: 0.85;">({{ $duplicateCount }} duplikat dibersihkan)</span>
                            @endif
                        </div>
                        @if ($recipientCount > 0)
                            <span style="font-family: ui-monospace, monospace; font-size: 0.78rem;">
                                Sampel: {{ $sampleRecipient['name'] }} ({{ $sampleRecipient['phone'] }})
                            </span>
                        @endif
                    </div>
                </div>

                <div class="gw-card-footer">
                    <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" class="gw-btn gw-btn-outline">
                        Batal
                    </a>
                    <button type="button" wire:click="nextStep" class="gw-btn gw-btn-primary" @disabled($recipientCount === 0 || $deviceId === '')>
                        Lanjut &rarr;
                    </button>
                </div>
            @endif

            {{-- STEP 2: TULIS PESAN --}}
            @if ($step === 2)
                <div class="gw-card-body">
                    <div>
                        <h2 class="gw-section-title">Tulis Pesan &amp; Pengaturan Anti-Ban</h2>
                        <p class="gw-section-desc">
                            Gunakan tag personalisasi agar setiap pesan terasa alami dan menurunkan risiko blokir WhatsApp.
                        </p>
                    </div>

                    <div class="gw-grid">
                        <div class="gw-field">
                            <label class="gw-label">Tipe Pesan <span class="gw-req">*</span></label>
                            <select wire:model.live="messageType" class="gw-select">
                                <option value="text">Pesan Teks Saja</option>
                                <option value="image">Gambar (Foto / Flyer + Caption)</option>
                                <option value="document">Dokumen / PDF / Brosur</option>
                                <option value="video">Video</option>
                                <option value="audio">Audio</option>
                            </select>
                        </div>

                        <div class="gw-field">
                            <label class="gw-label">Jeda Antar Pesan (detik) <span class="gw-req">*</span></label>
                            <input type="number" wire:model.live="delayIntervalSec" min="1" max="300" class="gw-input" />
                            <p class="gw-help">Rekomendasi aman: <strong>5 – 10 detik</strong> antar penerima.</p>
                        </div>

                        @if ($messageType !== 'text')
                            <div class="gw-field">
                                <label class="gw-label">Upload Berkas Media</label>
                                <input type="file" wire:model="uploadedFile" class="gw-file" />
                            </div>

                            <div class="gw-field">
                                <label class="gw-label">Atau URL Media Publik</label>
                                <input type="url" wire:model="mediaUrl" class="gw-input" placeholder="https://domain.com/flyer.png" />
                            </div>
                        @endif

                        <div class="gw-field gw-span-full">
                            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem;">
                                <label class="gw-label">Isi Pesan / Caption Template <span class="gw-req">*</span></label>
                                <div style="display: inline-flex; align-items: center; gap: 0.375rem;">
                                    <span class="gw-help">Sisipkan tag:</span>
                                    <button type="button" wire:click="insertTag('{name}')" class="gw-tag">{name}</button>
                                    <button type="button" wire:click="insertTag('{phone}')" class="gw-tag">{phone}</button>
                                </div>
                            </div>
                            <textarea
                                wire:model.live.debounce.250ms="textBody"
                                rows="6"
                                class="gw-textarea"
                                style="min-height: 160px;"
                                placeholder="Halo Kak {name}, terima kasih sudah menghubungi kami!..."
                            ></textarea>
                        </div>

                        <div class="gw-span-full">
                            <label class="gw-check-row">
                                <input type="checkbox" wire:model="simulateTyping" />
                                <span>Simulasikan indikator <strong>"Sedang mengetik..."</strong> sebelum setiap pesan dikirim.</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="gw-card-footer">
                    <button type="button" wire:click="prevStep" class="gw-btn gw-btn-outline">
                        &larr; Kembali
                    </button>
                    <button type="button" wire:click="nextStep" class="gw-btn gw-btn-primary">
                        Pratinjau &rarr;
                    </button>
                </div>
            @endif

            {{-- STEP 3: PRATINJAU & KIRIM --}}
            @if ($step === 3)
                <div class="gw-card-body">
                    <div>
                        <h2 class="gw-section-title">Pratinjau &amp; Konfirmasi Broadcast</h2>
                        <p class="gw-section-desc">
                            Periksa kembali ringkasan dan contoh tampilan pesan sebelum masuk ke antrean anti-ban.
                        </p>
                    </div>

                    <div class="gw-stats-row">
                        <div class="gw-stat-box">
                            <div class="gw-stat-label">Pengirim</div>
                            <div class="gw-stat-value" style="font-size: 1rem;">{{ $selectedDevice?->name ?? '-' }}</div>
                        </div>
                        <div class="gw-stat-box">
                            <div class="gw-stat-label">Total Penerima</div>
                            <div class="gw-stat-value">{{ $recipientCount }}</div>
                        </div>
                        <div class="gw-stat-box">
                            <div class="gw-stat-label">Jeda Anti-Ban</div>
                            <div class="gw-stat-value">{{ max(1, (int) $delayIntervalSec) }} dtk</div>
                        </div>
                        <div class="gw-stat-box">
                            <div class="gw-stat-label">Estimasi Selesai</div>
                            <div class="gw-stat-value">~{{ $estLabel }}</div>
                        </div>
                    </div>

                    <div class="gw-field">
                        <span class="gw-label">Contoh Pesan untuk {{ $sampleRecipient['name'] }} ({{ $sampleRecipient['phone'] }})</span>
                        <div style="padding: 1.25rem; border-radius: var(--gw-radius-sm); background: #efeae2; border: 1px solid var(--gw-border);">
                            <div class="gw-preview-bubble wa-text">{!! \App\Services\WhatsAppFormatter::toHtml($previewText) !!}</div>
                        </div>
                    </div>

                    @if ($selectedDevice && $selectedDevice->status !== 'connected')
                        <div class="gw-banner gw-banner-warn">
                            <strong>Perhatian:</strong> Perangkat pengirim saat ini berstatus <strong>{{ strtoupper($selectedDevice->status) }}</strong>. Pastikan berstatus <strong>CONNECTED</strong> sebelum menjadwalkan.
                        </div>
                    @endif
                </div>

                <div class="gw-card-footer">
                    <button type="button" wire:click="prevStep" class="gw-btn gw-btn-outline">
                        &larr; Ubah Pesan
                    </button>
                    <button type="submit" class="gw-btn gw-btn-primary">
                        Jadwalkan Broadcast ({{ $recipientCount }} Penerima) &rarr;
                    </button>
                </div>
            @endif
        </form>
    </div>
</x-filament-panels::page>
