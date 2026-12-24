<x-filament-panels::page>
    <div class="gw-page" wire:init="loadGroups">
        <p class="gw-subtitle">
            Kirim pesan langsung ke satu nomor atau grup WhatsApp melalui antrean anti-ban dengan pantauan status real-time.
        </p>

        <form wire:submit="send" class="gw-card">
            <div class="gw-card-header">
                <div>
                    <h2 class="gw-section-title">Detail Pengiriman</h2>
                    <p class="gw-section-desc">Mendukung teks, gambar, dokumen, video, audio, stiker, lokasi, kontak, dan polling.</p>
                </div>
            </div>

            <div class="gw-card-body">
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
                        <label class="gw-label">Tipe Pesan <span class="gw-req">*</span></label>
                        <select wire:model.live="messageType" class="gw-select">
                            <option value="text">Pesan Teks Saja</option>
                            <option value="image">Gambar (Image + Caption)</option>
                            <option value="document">Dokumen / PDF / File</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                            <option value="sticker">Stiker (WebP)</option>
                            <option value="location">Lokasi (GPS Pin)</option>
                            <option value="contact">Kontak (vCard)</option>
                            <option value="poll">Polling / Voting</option>
                        </select>
                    </div>

                    <div class="gw-field">
                        <label class="gw-label">Nomor Tujuan / JID Grup <span class="gw-req">*</span></label>
                        <input type="text" wire:model="recipient" class="gw-input" placeholder="081234567890 atau 1203630xxx@g.us" required />
                        <p class="gw-help">Format <code>08...</code> otomatis dinormalisasi ke <code>62...</code>.</p>
                    </div>

                    <div class="gw-field">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <label class="gw-label">Atau Pilih Cepat dari Kontak / Grup</label>
                            <button
                                type="button"
                                wire:click="loadGroups(true)"
                                wire:loading.attr="disabled"
                                wire:target="loadGroups"
                                class="gw-tag"
                                style="cursor: pointer;"
                            >
                                <span wire:loading.remove wire:target="loadGroups">↻ Muat Grup</span>
                                <span wire:loading wire:target="loadGroups">Memuat...</span>
                            </button>
                        </div>
                        <select class="gw-select" wire:change="selectContactPhone($event.target.value); $event.target.value = '';">
                            <option value="">-- Pilih Kontak atau Grup Aktif --</option>
                            @if (! empty($this->groups))
                                <optgroup label="Grup WhatsApp Aktif">
                                    @foreach ($this->groups as $g)
                                        <option value="{{ $g['jid'] ?? '' }}">{{ $g['name'] ?? ($g['jid'] ?? '-') }} ({{ $g['participant_count'] ?? 0 }} anggota)</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="Buku Kontak">
                                @foreach ($this->contacts as $c)
                                    <option value="{{ $c->phone_number }}">{{ $c->name }} ({{ $c->phone_number }})</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    @if (in_array($messageType, ['image', 'document', 'video', 'audio', 'sticker'], true))
                        <div class="gw-field">
                            <label class="gw-label">Upload Berkas Media (Maks 16 MB)</label>
                            <input type="file" wire:model="uploadedFile" class="gw-file" />
                        </div>

                        <div class="gw-field">
                            <label class="gw-label">Atau URL Media Publik</label>
                            <input type="url" wire:model="mediaUrl" class="gw-input" placeholder="https://domain.com/file.pdf" />
                        </div>
                    @endif

                    @if ($messageType === 'location')
                        <div class="gw-field">
                            <label class="gw-label">Latitude <span class="gw-req">*</span></label>
                            <input type="text" wire:model="latitude" class="gw-input" placeholder="-6.2088" required />
                        </div>
                        <div class="gw-field">
                            <label class="gw-label">Longitude <span class="gw-req">*</span></label>
                            <input type="text" wire:model="longitude" class="gw-input" placeholder="106.8456" required />
                        </div>
                        <div class="gw-field">
                            <label class="gw-label">Nama Tempat (Opsional)</label>
                            <input type="text" wire:model="locationName" class="gw-input" placeholder="Kantor Pusat" />
                        </div>
                        <div class="gw-field">
                            <label class="gw-label">Alamat (Opsional)</label>
                            <input type="text" wire:model="locationAddress" class="gw-input" placeholder="Jl. Sudirman No. 1" />
                        </div>
                    @elseif ($messageType === 'contact')
                        <div class="gw-field">
                            <label class="gw-label">Nama Kontak <span class="gw-req">*</span></label>
                            <input type="text" wire:model="contactName" class="gw-input" placeholder="CS Utama" required />
                        </div>
                        <div class="gw-field">
                            <label class="gw-label">Nomor Kontak <span class="gw-req">*</span></label>
                            <input type="text" wire:model="contactPhone" class="gw-input" placeholder="081299998888" required />
                        </div>
                    @elseif ($messageType === 'poll')
                        <div class="gw-field gw-span-full">
                            <label class="gw-label">Pertanyaan Polling <span class="gw-req">*</span></label>
                            <input type="text" wire:model="pollQuestion" class="gw-input" placeholder="Kapan jadwal meeting minggu ini?" required />
                        </div>
                        <div class="gw-field gw-span-full">
                            <label class="gw-label">Opsi Polling (pisahkan baris baru atau <code>;</code>) <span class="gw-req">*</span></label>
                            <textarea wire:model="pollOptionsRaw" rows="3" class="gw-textarea" required placeholder="Senin&#10;Rabu&#10;Jumat"></textarea>
                        </div>
                        <div class="gw-field">
                            <label class="gw-label">Maks Pilihan</label>
                            <input type="number" min="1" max="12" wire:model="pollSelectableCount" class="gw-input" />
                        </div>
                    @else
                        <div class="gw-field gw-span-full">
                            <label class="gw-label">
                                {{ $messageType === 'text' ? 'Isi Pesan Teks' : 'Caption / Keterangan Media (Opsional)' }}
                                @if ($messageType === 'text') <span class="gw-req">*</span> @endif
                            </label>
                            <textarea
                                wire:model="textBody"
                                rows="5"
                                class="gw-textarea"
                                style="min-height: 145px;"
                                @if ($messageType === 'text') required @endif
                                placeholder="Ketik isi pesan WhatsApp di sini..."
                            ></textarea>
                        </div>
                    @endif

                    <div class="gw-span-full" style="display: flex; flex-wrap: wrap; gap: 1.25rem; padding-top: 0.25rem;">
                        <label class="gw-check-row">
                            <input type="checkbox" wire:model="simulateTyping" />
                            <span>Simulasikan <strong>"Sedang mengetik..."</strong></span>
                        </label>
                        @if ($messageType === 'text')
                            <label class="gw-check-row">
                                <input type="checkbox" wire:model="linkPreview" />
                                <span>Pratinjau tautan otomatis</span>
                            </label>
                        @endif
                        @if (in_array($messageType, ['image', 'video'], true))
                            <label class="gw-check-row">
                                <input type="checkbox" wire:model="viewOnce" />
                                <span>Sekali lihat (View Once)</span>
                            </label>
                        @endif
                        <label class="gw-check-row">
                            <input type="checkbox" wire:model="asForward" />
                            <span>Tandai diteruskan (Forwarded)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="gw-card-footer">
                <a href="{{ \App\Filament\App\Resources\MessageResource::getUrl('index') }}" class="gw-btn gw-btn-outline">
                    Lihat Status Pengiriman
                </a>
                <button type="submit" class="gw-btn gw-btn-primary">
                    Kirim ke Antrean &rarr;
                </button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
