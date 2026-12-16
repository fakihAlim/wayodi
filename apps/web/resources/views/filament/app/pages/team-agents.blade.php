<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem; align-items: start;">
        <x-filament::section>
            <x-slot name="heading">Tambah CS Agent</x-slot>
            <x-slot name="description">
                Tambahkan anggota tim baru agar dapat login dan membalas pesan di Shared Inbox.
            </x-slot>

            <form wire:submit="addAgent" style="display: flex; flex-direction: column; gap: 0.875rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Nama Lengkap</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="text" wire:model="name" required />
                    </x-filament::input.wrapper>
                    @error('name') <p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Email</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="email" wire:model="email" required />
                    </x-filament::input.wrapper>
                    @error('email') <p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Password (untuk akun baru)</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="password" wire:model="password" />
                    </x-filament::input.wrapper>
                    @error('password') <p style="color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.25rem;">Role</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model="role">
                            <option value="agent">CS Agent</option>
                            <option value="admin">Workspace Admin</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button type="submit">
                    Tambah Agent
                </x-filament::button>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Daftar Tim &amp; CS Agent</x-slot>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.22); text-align: left; font-size: 0.75rem; opacity: 0.75;">
                            <th style="padding: 0.625rem 0.5rem;">Nama</th>
                            <th style="padding: 0.625rem 0.5rem;">Email</th>
                            <th style="padding: 0.625rem 0.5rem;">Role</th>
                            <th style="padding: 0.625rem 0.5rem; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->members as $member)
                            <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.14);">
                                <td style="padding: 0.75rem 0.5rem; font-weight: 600;">{{ $member->name }}</td>
                                <td style="padding: 0.75rem 0.5rem; opacity: 0.8;">{{ $member->email }}</td>
                                <td style="padding: 0.75rem 0.5rem;">
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; background: rgba(128, 128, 128, 0.14);">
                                        {{ strtoupper($member->pivot->role ?? 'agent') }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem 0.5rem; text-align: right;">
                                    @if ($member->pivot->role !== 'owner')
                                        <button
                                            type="button"
                                            wire:click="removeAgent({{ $member->id }})"
                                            style="background: none; border: none; color: #dc2626; font-size: 0.75rem; font-weight: 600; cursor: pointer;"
                                        >
                                            Hapus
                                        </button>
                                    @else
                                        <span style="font-size: 0.75rem; opacity: 0.6;">Owner</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
