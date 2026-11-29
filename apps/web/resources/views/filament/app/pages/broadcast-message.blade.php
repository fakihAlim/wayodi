<x-filament-panels::page>
    <form wire:submit="sendBroadcast" class="space-y-6">
        
        <!-- SECTION 1: PERANGKAT & METODE INPUT NOMOR -->
        <x-filament::section>
            <x-slot name="heading">1. Perangkat & Daftar Nomor Tujuan</x-slot>
            <x-slot name="description">
                Pilih nomor pengirim dan tentukan daftar nomor penerima (bisa copy-paste dengan titik koma atau upload CSV).
            </x-slot>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Perangkat Pengirim WhatsApp *</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="deviceId" required>
                            <option value="">-- Pilih Perangkat Pengirim --</option>
                            @foreach ($this->devices as $dev)
                                <option value="{{ $dev->id }}">
                                    {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} — {{ strtoupper($dev->status) }})
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Metode Input Nomor Tujuan *</label>
                    <div class="flex items-center gap-6 pt-2">
                        <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                            <input type="radio" wire:model.live="inputMethod" value="paste" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Ketik / Paste Nomor (Pemisah <b>;</b>)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                            <input type="radio" wire:model.live="inputMethod" value="csv" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Upload Berkas CSV</span>
                        </label>
                    </div>
                </div>

                @if ($inputMethod === 'paste')
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Daftar Nomor WhatsApp (Pemisah Titik Koma <code class="rounded bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 text-xs text-emerald-600 dark:text-emerald-400 font-mono">;</code>, Koma, atau Enter)
                        </label>
                        <x-filament::input.wrapper>
                            <textarea wire:model.live.debounce.400ms="rawNumbers" rows="4"
                                placeholder="Contoh: 081234567890; 081987654321; 6285711223344&#10;Atau format dengan nama: Budi|081234567890; Siti|081987654321"
                                class="w-full border-0 bg-transparent p-2 text-sm text-gray-900 focus:ring-0 dark:text-white font-mono"></textarea>
                        </x-filament::input.wrapper>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            💡 Format: Cukup masukkan nomor dipisah tanda <b>titik koma (;)</b>. Bisa juga menyertakan nama: <code class="font-mono text-gray-700 dark:text-gray-300">Nama|Nomor; Nama|Nomor</code>.
                        </p>
                    </div>
                @else
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Upload Berkas CSV (Kolom: Nomor, Nama)</label>
                        <input type="file" wire:model.live="csvFile" accept=".csv,.txt"
                            class="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Format CSV standar: Kolom 1 = Nomor HP (wajib), Kolom 2 = Nama (opsional). Pemisah bisa berupa koma (,) atau titik koma (;).
                        </p>
                    </div>
                @endif
            </div>

            <!-- RINGKASAN NOMOR YANG TERDETEKSI -->
            <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/60 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                        <x-filament::icon icon="heroicon-o-users" class="h-5 w-5" />
                    </div>
                    <div>
                        <div class="text-sm font-bold text-gray-900 dark:text-white">
                            Total Nomor Valid: <span class="text-emerald-600 dark:text-emerald-400">{{ count($parsedRecipients) }} Nomor</span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            @if ($duplicateCount > 0)
                                <span class="text-amber-500 font-medium">{{ $duplicateCount }} nomor duplikat otomatis dibersihkan.</span>
                            @else
                                Seluruh nomor unik dan siap diproses.
                            @endif
                        </div>
                    </div>
                </div>

                @if (count($parsedRecipients) > 0)
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        Sampel nomor: <span class="font-mono text-gray-700 dark:text-gray-300">{{ $parsedRecipients[0]['phone'] }} ({{ $parsedRecipients[0]['name'] }})</span>@if(count($parsedRecipients) > 1), dst...@endif
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- SECTION 2: KONTEN PESAN & TEMPLATE -->
        <x-filament::section>
            <x-slot name="heading">2. Konten Pesan Broadcast</x-slot>
            <x-slot name="description">
                Tulis pesan promosi atau pemberitahuan. Anda bisa menggunakan tag personalisasi nama pelanggan.
            </x-slot>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tipe Pesan *</label>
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

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Jeda Antar Pesan (Anti-Ban)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" wire:model="delayIntervalSec" min="1" max="300" placeholder="5" />
                    </x-filament::input.wrapper>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Rekomendasi: <b>5 – 10 detik</b> per nomor agar nomor pengirim terhindar dari pemblokiran.
                    </p>
                </div>

                @if ($messageType !== 'text')
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Upload Berkas Lampiran</label>
                        <input type="file" wire:model="uploadedFile" class="block w-full text-sm text-gray-600 dark:text-gray-300" />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Atau Gunakan URL Media Publik</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="mediaUrl" placeholder="https://domain-anda.com/brosur.pdf" />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <div class="md:col-span-2">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Isi Pesan / Caption Template *
                        </label>
                        <span class="text-xs text-gray-500">
                            Variabel: <code class="rounded bg-emerald-50 px-1 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">{name}</code>, 
                            <code class="rounded bg-emerald-50 px-1 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">{phone}</code>
                        </span>
                    </div>
                    <x-filament::input.wrapper>
                        <textarea wire:model="textBody" rows="5" required
                            placeholder="Halo Kak {name}, terima kasih telah berbelanja! Dapatkan promo spesial hari ini..."
                            class="w-full border-0 bg-transparent p-2 text-sm text-gray-900 focus:ring-0 dark:text-white"></textarea>
                    </x-filament::input.wrapper>
                </div>

                <div class="md:col-span-2">
                    <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" wire:model="simulateTyping" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900">
                        <span>Simulasikan indikator <b>"Sedang mengetik..."</b> selama 2 detik sebelum setiap pesan dikirim.</span>
                    </label>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-5 dark:border-gray-800">
                <x-filament::button type="submit" size="lg" color="success" icon="heroicon-o-paper-airplane">
                    Jadwalkan Broadcast ({{ count($parsedRecipients) }} Penerima)
                </x-filament::button>
            </div>
        </x-filament::section>

    </form>
</x-filament-panels::page>
