<x-filament-panels::page>
    <form wire:submit="send" class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-paper-airplane" class="h-5 w-5 text-emerald-500" />
                    <span class="text-base font-semibold">Pengiriman Pesan WhatsApp 1-on-1 (Manual)</span>
                </div>
            </x-slot>
            <x-slot name="description">
                Kirim pesan langsung ke satu nomor tujuan melalui antrean anti-ban dengan status pengiriman terpantau real-time.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- Perangkat Pengirim -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Perangkat Pengirim <span style="color: #ef4444;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="deviceId" required>
                            <option value="">-- Pilih Perangkat Pengirim --</option>
                            @foreach ($this->devices as $dev)
                                <option value="{{ $dev->id }}">
                                    {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} — {{ strtoupper($dev->status) }})
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <!-- Tipe Pesan -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Tipe Pesan <span style="color: #ef4444;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="messageType">
                            <option value="text">Pesan Teks Saja</option>
                            <option value="image">Gambar (Image + Caption)</option>
                            <option value="document">Dokumen / PDF / File</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <!-- Nomor WhatsApp Tujuan -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Nomor WhatsApp Tujuan <span style="color: #ef4444;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="recipient" placeholder="081234567890 atau 6281234567890" required />
                    </x-filament::input.wrapper>
                    <p style="margin-top: 0.25rem; font-size: 0.75rem; color: #9ca3af;">
                        Format 08... otomatis dinormalisasi ke 62...
                    </p>
                </div>

                <!-- Atau Pilih dari Buku Kontak / Grup WA -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Atau Pilih Cepat dari Kontak / Grup WA
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:change="selectContactPhone($event.target.value)">
                            <option value="">-- Pilih Kontak atau Grup Tersimpan --</option>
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
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <!-- Media Upload / URL (Jika bukan teks) -->
                @if ($messageType !== 'text')
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                            Upload Berkas Media (Maks 16 MB)
                        </label>
                        <input type="file" wire:model="uploadedFile"
                            style="width: 100%; display: block; border-radius: 0.5rem; border: 1px dashed #4b5563; background-color: #111827; color: #9ca3af; padding: 0.5rem 0.75rem; font-size: 0.875rem;" />
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                            Atau Gunakan URL Publik Media
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="mediaUrl" placeholder="https://domain.com/file.pdf" />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <!-- Kolom Isi Pesan (FULL WIDTH) -->
                <div style="grid-column: 1 / -1;">
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        {{ $messageType === 'text' ? 'Isi Pesan Teks' : 'Caption / Keterangan Media (Opsional)' }} <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea
                        wire:model="textBody"
                        rows="5"
                        required
                        placeholder="Ketik isi pesan WhatsApp di sini..."
                        style="width: 100%; min-height: 140px; display: block; border-radius: 0.5rem; border: 1px solid #374151; background-color: #111827; color: #f3f4f6; padding: 0.875rem 1rem; font-size: 0.875rem; line-height: 1.6; outline: none; transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;"
                        onfocus="this.style.borderColor='#10b981'; this.style.boxShadow='0 0 0 2px rgba(16, 185, 129, 0.25)';"
                        onblur="this.style.borderColor='#374151'; this.style.boxShadow='none';"
                    ></textarea>
                </div>

                <!-- Checkbox Simulasi Mengetik -->
                <div style="grid-column: 1 / -1;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: #e5e7eb;">
                        <input id="simTyping" type="checkbox" wire:model="simulateTyping" class="rounded text-emerald-500 focus:ring-emerald-500" style="border-radius: 4px; width: 1.125rem; height: 1.125rem;" />
                        <span>Simulasikan status <b>"Sedang mengetik..." (typing status)</b> sebelum pesan terkirim.</span>
                    </label>
                </div>
            </div>

            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #1f2937; display: flex; justify-content: flex-end; align-items: center;">
                <x-filament::button type="submit" size="lg" color="success" icon="heroicon-o-paper-airplane">
                    Kirim ke Antrean WhatsApp
                </x-filament::button>
            </div>
        </x-filament::section>
    </form>
</x-filament-panels::page>
