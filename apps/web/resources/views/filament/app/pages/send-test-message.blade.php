<x-filament-panels::page>
    @php
        $devicesList = $this->devices;
        $groupsList = $this->groups;
        $contactsList = $this->contacts;
        $makeInitial = function (?string $name, string $fallback): string {
            $source = trim((string) ($name ?: $fallback));
            return mb_strtoupper(mb_substr($source, 0, 1));
        };
    @endphp

    <div class="gw-split-root" wire:init="loadGroups">
        <form wire:submit="send" class="gw-split-grid">
            {{-- LEFT CARD: Sender Device & Quick Target Picker --}}
            <aside class="gw-split-card gw-split-left" x-data="{ targetFilter: '' }">
                <div class="gw-split-top">
                    <select wire:model.live="deviceId" class="gw-pill-select" style="width: 100%;" required title="Perangkat pengirim">
                        <option value="">-- Pilih Perangkat Pengirim --</option>
                        @foreach ($devicesList as $dev)
                            <option value="{{ $dev->id }}">
                                {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} - {{ strtoupper($dev->status) }})
                            </option>
                        @endforeach
                    </select>

                    <div style="display: flex; align-items: center; gap: 6px; min-width: 0;">
                        <div class="gw-split-search" style="flex: 1;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--gc-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" x-model="targetFilter" placeholder="Cari kontak / grup..." />
                        </div>
                        <button
                            type="button"
                            wire:click="loadGroups(true)"
                            wire:loading.attr="disabled"
                            wire:target="loadGroups"
                            class="gw-pill-btn"
                            title="Muat ulang daftar grup WhatsApp"
                        >
                            <span wire:loading.remove wire:target="loadGroups">&#8635;</span>
                            <span wire:loading wire:target="loadGroups">...</span>
                        </button>
                    </div>
                </div>

                <div class="gw-split-list">
                    @if (! empty($groupsList))
                        <div class="gw-split-group-label">Grup Aktif ({{ count($groupsList) }})</div>
                        @foreach ($groupsList as $g)
                            @php
                                $gJid = (string) ($g['jid'] ?? '');
                                $gName = (string) ($g['name'] ?? ($gJid ?: '-'));
                                $gCount = (int) ($g['participant_count'] ?? 0);
                                $gKey = mb_strtolower($gName . ' ' . $gJid);
                            @endphp
                            <button
                                type="button"
                                wire:key="grp-{{ $gJid }}"
                                wire:click="selectContactPhone('{{ $gJid }}')"
                                x-show="targetFilter === '' || @js($gKey).includes(targetFilter.toLowerCase())"
                                class="gw-split-row {{ $recipient === $gJid ? 'active' : '' }}"
                            >
                                <div class="gw-split-avatar">{{ $makeInitial($gName, 'G') }}</div>
                                <div class="gw-split-row-body">
                                    <div class="gw-split-row-title">{{ $gName }}</div>
                                    <div class="gw-split-row-sub">{{ $gCount }} anggota &bull; Grup</div>
                                </div>
                            </button>
                        @endforeach
                    @endif

                    <div class="gw-split-group-label">Buku Kontak ({{ $contactsList->count() }})</div>
                    @forelse ($contactsList as $c)
                        @php
                            $cKey = mb_strtolower($c->name . ' ' . $c->phone_number);
                        @endphp
                        <button
                            type="button"
                            wire:key="cnt-{{ $c->id }}"
                            wire:click="selectContactPhone('{{ $c->phone_number }}')"
                            x-show="targetFilter === '' || @js($cKey).includes(targetFilter.toLowerCase())"
                            class="gw-split-row {{ $recipient === $c->phone_number ? 'active' : '' }}"
                        >
                            <div class="gw-split-avatar">{{ $makeInitial($c->name, $c->phone_number) }}</div>
                            <div class="gw-split-row-body">
                                <div class="gw-split-row-title">{{ $c->name }}</div>
                                <div class="gw-split-row-sub">{{ $c->phone_number }}</div>
                            </div>
                        </button>
                    @empty
                        <div style="padding: 18px 12px; text-align: center; font-size: 12px; color: var(--gc-muted);">Belum ada kontak tersimpan.</div>
                    @endforelse
                </div>

                <div class="gw-split-foot">
                    <span>{{ count($groupsList) }} grup &bull; {{ $contactsList->count() }} kontak</span>
                    <a href="{{ \App\Filament\App\Pages\BroadcastMessage::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Broadcast</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Compact Single-Screen Message Composer --}}
            <section class="gw-split-card gw-split-right">
                <div class="gw-split-head">
                    <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0;">
                        <input
                            type="text"
                            wire:model="recipient"
                            class="gw-pill-input"
                            style="flex: 1; max-width: 340px;"
                            placeholder="Nomor tujuan: 081234567890 atau @g.us"
                            required
                        />
                        <select wire:model.live="messageType" class="gw-pill-select" style="flex: 0 0 auto;">
                            <option value="text">Teks</option>
                            <option value="image">Gambar</option>
                            <option value="document">Dokumen / PDF</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                            <option value="sticker">Stiker (WebP)</option>
                            <option value="location">Lokasi (GPS)</option>
                            <option value="contact">Kontak (vCard)</option>
                            <option value="poll">Polling</option>
                        </select>
                    </div>

                    <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" class="gw-pill-btn">
                        Riwayat
                    </a>
                </div>

                <div class="gw-split-toolbar">
                    <label class="gw-check-row" style="font-size: 12px;">
                        <input type="checkbox" wire:model="simulateTyping" />
                        <span>Sedang mengetik...</span>
                    </label>
                    @if ($messageType === 'text')
                        <label class="gw-check-row" style="font-size: 12px;">
                            <input type="checkbox" wire:model="linkPreview" />
                            <span>Pratinjau link</span>
                        </label>
                    @endif
                    @if (in_array($messageType, ['image', 'video'], true))
                        <label class="gw-check-row" style="font-size: 12px;">
                            <input type="checkbox" wire:model="viewOnce" />
                            <span>View Once</span>
                        </label>
                    @endif
                    <label class="gw-check-row" style="font-size: 12px;">
                        <input type="checkbox" wire:model="asForward" />
                        <span>Forwarded</span>
                    </label>
                    <span style="margin-left: auto; font-size: 11px; color: var(--gc-muted);"><code>08...</code> &rarr; <code>62...</code></span>
                </div>

                <div class="gw-split-frame">
                    @if (in_array($messageType, ['image', 'document', 'video', 'audio', 'sticker'], true))
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px; flex-shrink: 0;">
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <label class="gw-label" style="font-size: 11.5px;">Upload Media (Maks 16 MB)</label>
                                <input type="file" wire:model="uploadedFile" class="gw-file" style="padding: 0.4rem 0.75rem; font-size: 12px;" />
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <label class="gw-label" style="font-size: 11.5px;">Atau URL Media Publik</label>
                                <input type="url" wire:model="mediaUrl" class="gw-pill-input" style="padding: 0.48rem 0.85rem; width: 100%;" placeholder="https://domain.com/file.pdf" />
                            </div>
                        </div>
                    @endif

                    @if ($messageType === 'location')
                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Latitude <span class="gw-req">*</span></label>
                                <input type="text" wire:model="latitude" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="-6.2088" required />
                            </div>
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Longitude <span class="gw-req">*</span></label>
                                <input type="text" wire:model="longitude" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="106.8456" required />
                            </div>
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Nama Tempat (Opsional)</label>
                                <input type="text" wire:model="locationName" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="Kantor Pusat" />
                            </div>
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Alamat (Opsional)</label>
                                <input type="text" wire:model="locationAddress" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="Jl. Sudirman No. 1" />
                            </div>
                        </div>
                    @elseif ($messageType === 'contact')
                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Nama Kontak <span class="gw-req">*</span></label>
                                <input type="text" wire:model="contactName" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="CS Utama" required />
                            </div>
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Nomor Kontak <span class="gw-req">*</span></label>
                                <input type="text" wire:model="contactPhone" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="081299998888" required />
                            </div>
                        </div>
                    @elseif ($messageType === 'poll')
                        <div style="display: grid; grid-template-columns: minmax(0, 1fr) 120px; gap: 10px; flex-shrink: 0;">
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Pertanyaan Polling <span class="gw-req">*</span></label>
                                <input type="text" wire:model="pollQuestion" class="gw-input" style="padding: 0.5rem 0.75rem;" placeholder="Kapan jadwal meeting minggu ini?" required />
                            </div>
                            <div class="gw-field">
                                <label class="gw-label" style="font-size: 12px;">Maks Pilih</label>
                                <input type="number" min="1" max="12" wire:model="pollSelectableCount" class="gw-input" style="padding: 0.5rem 0.75rem;" />
                            </div>
                        </div>
                        <label class="gw-label" style="font-size: 12px; flex-shrink: 0;">Opsi Polling (pisahkan baris baru atau <code>;</code>) <span class="gw-req">*</span></label>
                        <textarea wire:model="pollOptionsRaw" class="gw-fill-textarea" required placeholder="Senin&#10;Rabu&#10;Jumat"></textarea>
                    @else
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                            <label class="gw-label" style="font-size: 12px;">
                                {{ $messageType === 'text' ? 'Isi Pesan Teks' : 'Caption / Keterangan Media (Opsional)' }}
                                @if ($messageType === 'text') <span class="gw-req">*</span> @endif
                            </label>
                            <span style="font-size: 11px; color: var(--gc-muted);">Mendukung *tebal*, _miring_, ~coret~, `kode`</span>
                        </div>
                        <textarea
                            wire:model="textBody"
                            class="gw-fill-textarea"
                            @if ($messageType === 'text') required @endif
                            placeholder="Ketik isi pesan WhatsApp di sini..."
                        ></textarea>
                    @endif
                </div>

                <div class="gw-split-foot">
                    <span>Masuk antrean anti-ban asinkron</span>
                    <button type="submit" class="gw-pill-send">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path>
                        </svg>
                        <span>Kirim ke Antrean</span>
                    </button>
                </div>
            </section>
        </form>
    </div>
</x-filament-panels::page>
