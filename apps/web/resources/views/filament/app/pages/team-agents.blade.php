<x-filament-panels::page>
    <style>
        .wg-page-grid {
            --wg-surface: #ffffff;
            --wg-surface-alt: #f8fafc;
            --wg-border: #e2e8f0;
            --wg-text: #0f172a;
            --wg-muted: #64748b;
            --wg-accent: #059669;
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 20px;
            align-items: start;
            color: var(--wg-text);
        }
        html.dark .wg-page-grid {
            --wg-surface: #18181b;
            --wg-surface-alt: #27272a;
            --wg-border: rgba(255, 255, 255, 0.12);
            --wg-text: #f4f4f5;
            --wg-muted: #a1a1aa;
            --wg-accent: #10b981;
        }
        .wg-card {
            background: var(--wg-surface);
            border: 1px solid var(--wg-border);
            border-radius: 12px;
            padding: 20px;
        }
        .wg-label { display: block; font-size: 12px; font-weight: 600; color: var(--wg-text); margin-bottom: 5px; }
        .wg-input {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--wg-border);
            background: var(--wg-surface);
            color: var(--wg-text);
            font-size: 13px;
        }
        .wg-btn-submit {
            width: 100%;
            padding: 9px 14px;
            border-radius: 8px;
            border: none;
            background: var(--wg-accent);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .wg-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .wg-table th {
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: var(--wg-muted);
            padding: 10px 8px;
            border-bottom: 1px solid var(--wg-border);
        }
        .wg-table td {
            padding: 12px 8px;
            border-bottom: 1px solid var(--wg-border);
            color: var(--wg-text);
        }
        @media (max-width: 900px) {
            .wg-page-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="wg-page-grid">
        <div class="wg-card">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0;">Tambah CS Agent</h3>
            <p style="font-size: 12px; color: var(--wg-muted); margin: 4px 0 16px;">
                Tambahkan anggota tim baru agar dapat login dan membalas pesan di Shared Inbox.
            </p>

            <form wire:submit="addAgent" style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <label class="wg-label">Nama Lengkap</label>
                    <input type="text" wire:model="name" required class="wg-input" />
                    @error('name') <p style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="wg-label">Email</label>
                    <input type="email" wire:model="email" required class="wg-input" />
                    @error('email') <p style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="wg-label">Password (untuk akun baru)</label>
                    <input type="password" wire:model="password" class="wg-input" />
                    @error('password') <p style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="wg-label">Role</label>
                    <select wire:model="role" class="wg-input">
                        <option value="agent">CS Agent</option>
                        <option value="admin">Workspace Admin</option>
                    </select>
                </div>

                <button type="submit" class="wg-btn-submit">Tambah Agent</button>
            </form>
        </div>

        <div class="wg-card" style="overflow-x: auto;">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 12px;">Daftar Tim &amp; CS Agent</h3>

            <table class="wg-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->members as $member)
                        <tr>
                            <td style="font-weight: 600;">{{ $member->name }}</td>
                            <td style="color: var(--wg-muted);">{{ $member->email }}</td>
                            <td>
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 600; background: var(--wg-surface-alt); color: var(--wg-text);">
                                    {{ strtoupper($member->pivot->role ?? 'agent') }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                @if ($member->pivot->role !== 'owner')
                                    <button
                                        type="button"
                                        wire:click="removeAgent({{ $member->id }})"
                                        style="background: none; border: none; color: #dc2626; font-size: 12px; font-weight: 600; cursor: pointer;"
                                    >
                                        Hapus
                                    </button>
                                @else
                                    <span style="font-size: 12px; color: var(--wg-muted);">Owner</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
