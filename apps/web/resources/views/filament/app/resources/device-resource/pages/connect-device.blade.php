<x-filament-panels::page>
    @php
        /** @var \App\Models\Device $device */
        $device = $this->getRecord();
    @endphp

    <div wire:poll.3s="refreshFromEngine(true)" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Kartu Status & QR Code --}}
        <x-filament::section>
            <x-slot name="heading">
                Metode 1: Scan QR Code WhatsApp
            </x-slot>
            <x-slot name="description">
                Buka WhatsApp di ponsel &rarr; Perangkat Tertaut &rarr; Tautkan Perangkat.
            </x-slot>

            <div class="flex flex-col items-center justify-center space-y-4 py-4">
                @if ($device->status === 'connected')
                    <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-6 text-center">
                        <div class="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                            Perangkat Terhubung Aktif
                        </div>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Nomor: <strong>{{ $device->phone_number ?? '—' }}</strong>
                            @if ($device->push_name)
                                ({{ $device->push_name }})
                            @endif
                        </p>
                    </div>
                @elseif ($this->qrSvg)
                    <div class="w-64 rounded-xl bg-white p-4 shadow">
                        {!! $this->qrSvg !!}
                    </div>
                    <p class="text-xs text-gray-500">
                        QR diperbarui otomatis setiap ~20 detik. Silakan pindai dari WhatsApp ponsel Anda.
                    </p>
                @else
                    <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                        <p class="text-sm text-gray-500">
                            Klik tombol di bawah untuk membangkitkan sesi QR Code baru.
                        </p>
                    </div>
                @endif

                @if ($device->status !== 'connected')
                    <x-filament::button wire:click="startQrSession" color="primary" icon="heroicon-o-qr-code">
                        Mulai / Muat Ulang QR Code
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>

        {{-- Kartu Pairing Code 8 Digit --}}
        <x-filament::section>
            <x-slot name="heading">
                Metode 2: Tautkan dengan Nomor Telepon (Pairing Code)
            </x-slot>
            <x-slot name="description">
                Cocok jika Anda membuka dashboard ini dari ponsel yang sama dan tidak bisa memindai layar.
            </x-slot>

            <div class="space-y-4 py-2">
                @if ($device->last_pairing_code && $device->status !== 'connected')
                    <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-5 text-center">
                        <div class="text-xs uppercase tracking-wider text-amber-600 dark:text-amber-400">
                            Kode Tautan Anda
                        </div>
                        <div class="mt-2 font-mono text-3xl font-extrabold tracking-widest text-gray-900 dark:text-white">
                            {{ $device->last_pairing_code }}
                        </div>
                        <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                            Buka notifikasi WhatsApp di ponsel Anda lalu ketik 8 karakter di atas.
                        </p>
                    </div>
                @endif

                @if ($device->status !== 'connected')
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Nomor WhatsApp (Contoh: 081234567890)
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="pairingPhone"
                                placeholder="081234567890"
                            />
                        </x-filament::input.wrapper>
                    </div>

                    <x-filament::button wire:click="requestPairingCode" color="info" icon="heroicon-o-device-phone-mobile">
                        Minta Pairing Code 8-Digit
                    </x-filament::button>
                @else
                    <p class="text-sm text-gray-500">
                        Perangkat ini sudah tertaut. Untuk mengganti nomor, lakukan Logout terlebih dahulu dari daftar perangkat.
                    </p>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
