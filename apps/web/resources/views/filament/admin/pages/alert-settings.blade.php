<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Konfigurasi Email Alert</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Sistem akan mengirim email otomatis saat WA Engine Node offline/pulih atau saat Queue Worker macet melebihi batas timeout.
            </p>

            <form wire:submit="save" class="mt-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email Penerima Alert</label>
                    <input
                        type="email"
                        wire:model="alertEmail"
                        required
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        placeholder="yodi@uvers.ac.id"
                    />
                    @error('alertEmail')
                        <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cooldown Alert (Menit)</label>
                        <input
                            type="number"
                            min="1"
                            max="1440"
                            wire:model="alertCooldownMinutes"
                            class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />
                        <p class="mt-1 text-xs text-gray-500">Jeda minimal antar email alert untuk insiden yang sama.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Timeout Heartbeat Worker (Menit)</label>
                        <input
                            type="number"
                            min="1"
                            max="120"
                            wire:model="workerTimeoutMinutes"
                            class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />
                        <p class="mt-1 text-xs text-gray-500">Batas waktu maksimal worker tidak merespons sebelum alert dikirim.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        id="alertEnabled"
                        type="checkbox"
                        wire:model="alertEnabled"
                        class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                    />
                    <label for="alertEnabled" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Aktifkan notifikasi email otomatis saat Node/Worker bermasalah
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-3">
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500"
                    >
                        Simpan Pengaturan
                    </button>

                    <button
                        type="button"
                        wire:click="sendTestEmail"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200"
                    >
                        Kirim Test Email Alert
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Status Worker & Monitor</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Email Aktif</dt>
                    <dd class="font-medium text-gray-900 dark:text-white">{{ $alertEmail }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Status Alert</dt>
                    <dd class="font-medium {{ $alertEnabled ? 'text-success-600' : 'text-gray-500' }}">
                        {{ $alertEnabled ? 'Aktif' : 'Nonaktif' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Heartbeat Worker Terakhir</dt>
                    <dd class="font-mono text-xs text-gray-900 dark:text-gray-200">
                        {{ $lastWorkerHeartbeat ?? 'Belum tercatat' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</x-filament-panels::page>
