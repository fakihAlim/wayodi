<x-filament-panels::page>
    <form wire:submit="send" class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Pengiriman Pesan WhatsApp 1-on-1</x-slot>
            <x-slot name="description">
                Pesan diproses melalui antrean anti-ban yang sama dengan REST API v1 dan statusnya dapat dipantau secara real-time.
            </x-slot>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Perangkat Pengirim</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="deviceId">
                            <option value="">-- Pilih Perangkat --</option>
                            @foreach ($this->devices as $dev)
                                <option value="{{ $dev->id }}">
                                    {{ $dev->name }} ({{ $dev->phone_number ?? 'belum tertaut' }} — {{ strtoupper($dev->status) }})
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tipe Pesan</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="messageType">
                            <option value="text">Pesan Teks</option>
                            <option value="image">Gambar (Image + Caption)</option>
                            <option value="document">Dokumen / PDF / File</option>
                            <option value="video">Video</option>
                            <option value="audio">Audio</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nomor WhatsApp Tujuan</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="recipient" placeholder="081234567890 atau 6281234567890" />
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Atau Pilih Cepat dari Buku Kontak</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:change="selectContactPhone($event.target.value)">
                            <option value="">-- Pilih Kontak Tersimpan --</option>
                            @foreach ($this->contacts as $c)
                                <option value="{{ $c->phone_number }}">{{ $c->name }} ({{ $c->phone_number }})</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if ($messageType !== 'text')
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Upload Berkas Media (Maks 16 MB)</label>
                        <input type="file" wire:model="uploadedFile" class="block w-full text-sm text-gray-600 dark:text-gray-300" />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Atau Gunakan URL Publik Media</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="url" wire:model="mediaUrl" placeholder="https://domain.com/file.pdf" />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                        {{ $messageType === 'text' ? 'Isi Pesan Teks' : 'Caption / Keterangan (Opsional)' }}
                    </label>
                    <textarea
                        wire:model="textBody"
                        rows="5"
                        class="w-full rounded-lg border border-gray-300 bg-white p-3 text-sm text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        placeholder="Ketik isi pesan WhatsApp di sini..."
                    ></textarea>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <input id="simTyping" type="checkbox" wire:model="simulateTyping" class="rounded border-gray-300 text-emerald-600" />
                    <label for="simTyping" class="text-sm text-gray-700 dark:text-gray-300">
                        Simulasikan status "Sedang mengetik..." sebelum pesan terkirim
                    </label>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-filament::button type="submit" color="primary" icon="heroicon-o-paper-airplane">
                    Kirim ke Antrean WhatsApp
                </x-filament::button>
            </div>
        </x-filament::section>
    </form>
</x-filament-panels::page>
