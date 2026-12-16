<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Tambah CS Agent</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Tambahkan anggota tim baru atau hubungkan akun yang sudah ada agar dapat membalas pesan di Shared Inbox.
            </p>

            <form wire:submit="addAgent" class="mt-4 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Lengkap</label>
                    <input
                        type="text"
                        wire:model="name"
                        required
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                    @error('name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                    <input
                        type="email"
                        wire:model="email"
                        required
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                    @error('email') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password (untuk akun baru)</label>
                    <input
                        type="password"
                        wire:model="password"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                    @error('password') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Role</label>
                    <select
                        wire:model="role"
                        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="agent">CS Agent</option>
                        <option value="admin">Workspace Admin</option>
                    </select>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500"
                >
                    Tambah Agent
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Daftar Tim & CS Agent</h3>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                            <th class="py-2 pr-4">Nama</th>
                            <th class="py-2 pr-4">Email</th>
                            <th class="py-2 pr-4">Role</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($this->members as $member)
                            <tr>
                                <td class="py-3 pr-4 font-medium text-gray-900 dark:text-white">{{ $member->name }}</td>
                                <td class="py-3 pr-4 text-gray-600 dark:text-gray-300">{{ $member->email }}</td>
                                <td class="py-3 pr-4">
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ strtoupper($member->pivot->role ?? 'agent') }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    @if ($member->pivot->role !== 'owner')
                                        <button
                                            type="button"
                                            wire:click="removeAgent({{ $member->id }})"
                                            class="text-xs font-semibold text-danger-600 hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    @else
                                        <span class="text-xs text-gray-400">Owner</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
