<x-filament-panels::page>
    @php
        $quota = $this->agentQuota;
        $members = $this->members;
    @endphp

    <div class="gw-split-root">
        <div class="gw-split-grid">
            {{-- LEFT CARD: Add CS Agent Form --}}
            <aside class="gw-split-card gw-split-left">
                <div class="gw-split-top">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                        <span style="font-size: 13px; font-weight: 700; color: var(--gc-ink);">Tambah CS Agent</span>
                        <span class="gw-badge {{ $quota['isFull'] ? 'gw-badge-warn' : 'gw-badge-info' }}">
                            {{ $quota['label'] }}
                        </span>
                    </div>
                    <div style="font-size: 11.5px; color: var(--gc-muted); line-height: 1.4;">
                        Anggota tim dapat login dan membalas percakapan di Shared Inbox.
                    </div>
                </div>

                <form wire:submit="addAgent" class="gw-split-frame" style="margin: 10px 12px 8px; padding: 12px; gap: 10px;">
                    <div class="gw-field">
                        <label class="gw-label" style="font-size: 12px;">Nama Lengkap <span class="gw-req">*</span></label>
                        <input type="text" wire:model="name" class="gw-input" style="padding: 7px 11px; font-size: 12.5px;" placeholder="Contoh: Rina CS" required />
                        @error('name') <span style="color: var(--gw-danger); font-size: 11px;">{{ $message }}</span> @enderror
                    </div>

                    <div class="gw-field">
                        <label class="gw-label" style="font-size: 12px;">Email <span class="gw-req">*</span></label>
                        <input type="email" wire:model="email" class="gw-input" style="padding: 7px 11px; font-size: 12.5px;" placeholder="cs@domain.com" required />
                        @error('email') <span style="color: var(--gw-danger); font-size: 11px;">{{ $message }}</span> @enderror
                    </div>

                    <div class="gw-field">
                        <label class="gw-label" style="font-size: 12px;">Password (akun baru)</label>
                        <input type="password" wire:model="password" class="gw-input" style="padding: 7px 11px; font-size: 12.5px;" placeholder="Min. 8 karakter" />
                        @error('password') <span style="color: var(--gw-danger); font-size: 11px;">{{ $message }}</span> @enderror
                        <p class="gw-help">Kosongkan jika email sudah terdaftar.</p>
                    </div>

                    <div class="gw-field">
                        <label class="gw-label" style="font-size: 12px;">Role</label>
                        <select wire:model="role" class="gw-select" style="padding: 7px 11px; font-size: 12.5px;">
                            <option value="agent">CS Agent</option>
                            <option value="admin">Workspace Admin</option>
                        </select>
                    </div>

                    <button type="submit" class="gw-pill-send" style="width: 100%; margin-top: auto;">
                        + Tambah Anggota
                    </button>
                </form>

                <div class="gw-split-foot">
                    <span>Template cepat tersedia</span>
                    <a href="{{ \App\Filament\App\Resources\QuickReplyResource::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Balasan Cepat</a>
                </div>
            </aside>

            {{-- RIGHT CARD: Team Directory --}}
            <section class="gw-split-card gw-split-right">
                <header class="gw-split-head">
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: var(--gc-ink);">Daftar Tim &amp; CS Agent</div>
                        <div style="font-size: 11.5px; color: var(--gc-muted);">{{ $members->count() }} anggota tampil</div>
                    </div>

                    <div class="gw-split-search" style="width: 240px; max-width: 100%;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--gc-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" wire:model.live.debounce.250ms="search" placeholder="Cari nama atau email..." />
                    </div>
                </header>

                <div class="gw-split-frame" style="padding: 0; overflow: auto;">
                    <table class="gw-table">
                        <thead style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th>Anggota</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($members as $member)
                                @php
                                    $memberRole = (string) ($member->pivot->role ?? 'agent');
                                    $initial = mb_strtoupper(mb_substr(trim((string) $member->name), 0, 1));
                                @endphp
                                <tr wire:key="member-{{ $member->id }}">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 9px;">
                                            <div class="gw-split-avatar" style="width: 28px; height: 28px; font-size: 11px;">{{ $initial }}</div>
                                            <strong style="font-size: 13px;">{{ $member->name }}</strong>
                                        </div>
                                    </td>
                                    <td style="color: var(--gc-muted);">{{ $member->email }}</td>
                                    <td>
                                        <span class="gw-badge {{ $memberRole === 'owner' ? 'gw-badge-ok' : ($memberRole === 'admin' ? 'gw-badge-info' : '') }}" style="{{ $memberRole === 'agent' ? 'background: var(--gc-muted-bg); color: var(--gc-muted);' : '' }}">
                                            {{ strtoupper($memberRole) }}
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        @if ($memberRole !== 'owner')
                                            <button
                                                type="button"
                                                wire:click="removeAgent({{ $member->id }})"
                                                wire:confirm="Hapus {{ $member->name }} ({{ $member->email }}) dari workspace ini?"
                                                class="gw-danger-link"
                                            >
                                                Hapus
                                            </button>
                                        @else
                                            <span style="font-size: 11.5px; color: var(--gc-muted);">Pemilik</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="padding: 2rem; text-align: center; color: var(--gc-muted);">
                                        Tidak ada anggota tim yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <footer class="gw-split-foot">
                    <span>Kuota agen: {{ $quota['label'] }}</span>
                    <a href="{{ \App\Filament\App\Pages\SharedInbox::getUrl() }}" style="color: var(--gc-accent-ink); font-weight: 600; text-decoration: none;">Buka Inbox</a>
                </footer>
            </section>
        </div>
    </div>
</x-filament-panels::page>
