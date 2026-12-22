<x-filament-panels::page>
    <form wire:submit="sendBroadcast" class="space-y-6">
        
        <!-- CARD 1: PERANGKAT & SUMBER NOMOR TUJUAN -->
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-500 font-bold text-xs border border-emerald-500/20">1</span>
                    <span class="text-base font-semibold">Perangkat Pengirim & Daftar Nomor Tujuan</span>
                </div>
            </x-slot>
            <x-slot name="description">
                Pilih perangkat WhatsApp pengirim, lalu masukkan daftar nomor tujuan (bisa copy-paste dengan titik koma atau upload CSV).
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- Pilih Perangkat -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Perangkat Pengirim WhatsApp <span style="color: #ef4444;">*</span>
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

                <!-- Pilihan Metode Input -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Metode Input Nomor Tujuan <span style="color: #ef4444;">*</span>
                    </label>
                    <div style="display: flex; gap: 1.5rem; padding-top: 0.5rem; align-items: center;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: #e5e7eb;">
                            <input type="radio" wire:model.live="inputMethod" value="paste" class="text-emerald-500 focus:ring-emerald-500">
                            <span>Ketik / Paste Nomor (Pemisah <b>;</b>)</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: #e5e7eb;">
                            <input type="radio" wire:model.live="inputMethod" value="csv" class="text-emerald-500 focus:ring-emerald-500">
                            <span>Upload Berkas CSV</span>
                        </label>
                    </div>
                </div>

                <!-- Tambah Grup WhatsApp Cepat -->
                @if (! empty($this->groups))
                    <div style="grid-column: 1 / -1;">
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                            Tambahkan Grup WhatsApp Aktif (Opsional)
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:change="addGroupRecipient($event.target.value); $event.target.value = '';">
                                <option value="">-- Pilih Grup untuk Ditambahkan ke Daftar Tujuan --</option>
                                @foreach ($this->groups as $g)
                                    <option value="{{ $g['jid'] ?? '' }}">{{ $g['name'] ?? ($g['jid'] ?? '-') }} ({{ $g['participant_count'] ?? 0 }} anggota)</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <!-- Input Nomor Textarea / CSV (FULL WIDTH) -->
                <div style="grid-column: 1 / -1;">
                    @if ($inputMethod === 'paste')
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                            <label style="font-size: 0.875rem; font-weight: 500; color: #e5e7eb;">
                                Daftar Nomor WhatsApp (Pemisah Titik Koma <code style="background: rgba(16, 185, 129, 0.15); color: #34d399; padding: 2px 6px; border-radius: 4px; font-weight: bold;">;</code>, Koma, atau Enter)
                            </label>
                            <span style="font-size: 0.75rem; color: #9ca3af;">
                                Contoh: <code style="color: #cbd5e1;">08123456789; 08198765432</code>
                            </span>
                        </div>
                        <textarea
                            wire:model.live.debounce.300ms="rawNumbers"
                            rows="5"
                            placeholder="Ketik atau paste nomor di sini dipisah titik koma (;), koma (,), atau baris baru (enter)...&#10;Contoh: 081234567890; 081987654321; 6285711223344&#10;Atau format dengan nama: Budi|081234567890; Siti|081987654321"
                            style="width: 100%; min-height: 130px; display: block; border-radius: 0.5rem; border: 1px solid #374151; background-color: #111827; color: #f3f4f6; padding: 0.75rem 1rem; font-size: 0.875rem; line-height: 1.5; font-family: monospace; outline: none; transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;"
                            onfocus="this.style.borderColor='#10b981'; this.style.boxShadow='0 0 0 2px rgba(16, 185, 129, 0.25)';"
                            onblur="this.style.borderColor='#374151'; this.style.boxShadow='none';"
                        ></textarea>
                        <p style="margin-top: 0.375rem; font-size: 0.75rem; color: #9ca3af;">
                            💡 <b>Format didukung:</b> Nomor saja (<code style="color: #e2e8f0;">08123456789; 08198765432</code>) atau dengan nama (<code style="color: #e2e8f0;">Nama|Nomor; Nama|Nomor</code>). Nomor otomatis dinormalisasi ke format internasional (62...).
                        </p>
                    @else
                        <div>
                            <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                                Upload Berkas CSV (Kolom 1: Nomor, Kolom 2: Nama)
                            </label>
                            <input type="file" wire:model.live="csvFile" accept=".csv,.txt"
                                style="width: 100%; display: block; border-radius: 0.5rem; border: 1px dashed #4b5563; background-color: #111827; color: #9ca3af; padding: 0.75rem 1rem; font-size: 0.875rem;" />
                            <p style="margin-top: 0.375rem; font-size: 0.75rem; color: #9ca3af;">
                                Format berkas: File teks/CSV dengan kolom nomor telepon dan nama pelanggan. Pemisah bisa berupa koma (,) atau titik koma (;).
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- KOTAK STATISTIK NOMOR TERDETEKSI -->
            <div style="margin-top: 1.25rem; border-radius: 0.75rem; border: 1px solid #1f2937; background: #0f172a; padding: 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="display: flex; height: 2.75rem; width: 2.75rem; align-items: center; justify-content: center; border-radius: 0.75rem; background: rgba(16, 185, 129, 0.15); color: #34d399;">
                        <x-filament::icon icon="heroicon-o-users" class="h-6 w-6" />
                    </div>
                    <div>
                        <div style="font-size: 0.9375rem; font-weight: 700; color: #f9fafb;">
                            Total Nomor Valid: <span style="color: #34d399; font-size: 1.125rem;">{{ count($parsedRecipients) }} Nomor</span>
                        </div>
                        <div style="font-size: 0.75rem; color: #9ca3af;">
                            @if ($duplicateCount > 0)
                                <span style="color: #f59e0b; font-weight: 500;">⚠️ {{ $duplicateCount }} nomor duplikat otomatis dibersihkan.</span>
                            @else
                                Seluruh nomor unik dan siap diproses antrean.
                            @endif
                        </div>
                    </div>
                </div>

                @if (count($parsedRecipients) > 0)
                    <div style="font-size: 0.75rem; color: #9ca3af; background: #1e293b; padding: 0.375rem 0.75rem; border-radius: 0.5rem; border: 1px solid #334155;">
                        Sampel: <span style="font-family: monospace; color: #38bdf8; font-weight: 600;">{{ $parsedRecipients[0]['phone'] }}</span> ({{ $parsedRecipients[0]['name'] }})@if(count($parsedRecipients) > 1), dst ({{ count($parsedRecipients) - 1 }} nomor lagi)@endif
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- CARD 2: KONTEN PESAN & TEMPLATE PERSONALISASI -->
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-500 font-bold text-xs border border-emerald-500/20">2</span>
                    <span class="text-base font-semibold">Konten Pesan & Proteksi Anti-Ban</span>
                </div>
            </x-slot>
            <x-slot name="description">
                Tuliskan pesan promosi, pengumuman, atau notifikasi. Gunakan tag personalisasi agar pesan lebih ramah dan tidak terbaca seperti spam.
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- Tipe Pesan -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Tipe Pesan <span style="color: #ef4444;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="messageType">
                            <option value="text">Pesan Teks Saja</option>
                            <option value="image">Gambar (Foto / Flyer + Teks)</option>
                            <option value="document">Dokumen / PDF / Brosur</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <!-- Jeda Delay Anti-Ban -->
                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                        Jeda Antar Pesan (Anti-Ban) <span style="color: #ef4444;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" wire:model="delayIntervalSec" min="1" max="300" placeholder="5" />
                    </x-filament::input.wrapper>
                    <p style="margin-top: 0.375rem; font-size: 0.75rem; color: #9ca3af;">
                        Rekomendasi: <b>5 – 10 detik</b> per nomor agar nomor WhatsApp Anda aman dari blokir.
                    </p>
                </div>

                <!-- Upload Media (jika bukan teks) -->
                @if ($messageType !== 'text')
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                            Upload Berkas Media
                        </label>
                        <input type="file" wire:model="uploadedFile"
                            style="width: 100%; display: block; border-radius: 0.5rem; border: 1px dashed #4b5563; background-color: #111827; color: #9ca3af; padding: 0.5rem 0.75rem; font-size: 0.875rem;" />
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.375rem; color: #e5e7eb;">
                            Atau Gunakan URL Media Publik
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="mediaUrl" placeholder="https://domain-anda.com/brosur.pdf" />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <!-- Kolom Isi Pesan / Caption (FULL WIDTH) -->
                <div style="grid-column: 1 / -1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                        <label style="font-size: 0.875rem; font-weight: 500; color: #e5e7eb;">
                            Isi Pesan / Caption Template <span style="color: #ef4444;">*</span>
                        </label>
                        <div style="font-size: 0.75rem; color: #9ca3af; display: flex; align-items: center; gap: 0.375rem;">
                            <span>Tag dinamis:</span>
                            <span style="background: rgba(16, 185, 129, 0.15); color: #34d399; padding: 1px 6px; border-radius: 4px; font-family: monospace; font-size: 0.75rem;">{name}</span>
                            <span style="background: rgba(16, 185, 129, 0.15); color: #34d399; padding: 1px 6px; border-radius: 4px; font-family: monospace; font-size: 0.75rem;">{phone}</span>
                        </div>
                    </div>
                    <textarea
                        wire:model="textBody"
                        rows="6"
                        required
                        placeholder="Halo Kak {name}, terima kasih telah menjadi pelanggan setia kami!&#10;&#10;Dapatkan diskon spesial hari ini khusus nomor {phone}. Hubungi kami untuk informasi lebih lanjut..."
                        style="width: 100%; min-height: 150px; display: block; border-radius: 0.5rem; border: 1px solid #374151; background-color: #111827; color: #f3f4f6; padding: 0.875rem 1rem; font-size: 0.875rem; line-height: 1.6; outline: none; transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;"
                        onfocus="this.style.borderColor='#10b981'; this.style.boxShadow='0 0 0 2px rgba(16, 185, 129, 0.25)';"
                        onblur="this.style.borderColor='#374151'; this.style.boxShadow='none';"
                    ></textarea>
                </div>

                <!-- Opsi Simulasi Mengetik -->
                <div style="grid-column: 1 / -1;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: #e5e7eb;">
                        <input type="checkbox" wire:model="simulateTyping" class="rounded text-emerald-500 focus:ring-emerald-500" style="border-radius: 4px; width: 1.125rem; height: 1.125rem;">
                        <span>Simulasikan indikator <b>"Sedang mengetik..." (typing status)</b> selama 2 detik sebelum setiap pesan dikirim.</span>
                    </label>
                </div>
            </div>

            <!-- TOMBOL KIRIM -->
            <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #1f2937; display: flex; justify-content: flex-end; align-items: center; gap: 1rem;">
                <x-filament::button type="submit" size="lg" color="success" icon="heroicon-o-paper-airplane">
                    Jadwalkan Broadcast ({{ count($parsedRecipients) }} Penerima)
                </x-filament::button>
            </div>
        </x-filament::section>

    </form>
</x-filament-panels::page>
