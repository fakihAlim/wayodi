<x-filament-panels::page>
    <style>
        /* Keep Shared Inbox locked inside viewport at 100% zoom with zero outer scroll */
        .fi-main:has(.gc-root) {
            max-width: 100% !important;
            padding-inline: 1.25rem !important;
        }
        .fi-page:has(.gc-root) .fi-page-header-main-ctn,
        .fi-page:has(.gc-root) .fi-page-content {
            gap: 0.75rem !important;
            padding-top: 0.75rem !important;
            padding-bottom: 0.75rem !important;
        }
        .fi-page:has(.gc-root) .fi-header-heading {
            font-size: 1.35rem !important;
        }

        .gc-root {
            --gc-card: #ffffff;
            --gc-canvas: #ffffff;
            --gc-muted-bg: #f4f7f9;
            --gc-hover: #f5f9fb;
            --gc-active: #e2f1f8;
            --gc-border: #e2e8f0;
            --gc-border-strong: #cbd5e1;
            --gc-ink: #0f172a;
            --gc-muted: #64748b;
            --gc-accent: #0e7490;
            --gc-accent-hover: #0c627a;
            --gc-accent-soft: #d9eef5;
            --gc-accent-ink: #0b5d73;
            --gc-out-bg: #d4ecf7;
            --gc-out-border: #b8dfef;
            --gc-in-bg: #ffffff;
            --gc-in-border: #e2e8f0;
            --gc-quote-bg: rgba(15, 23, 42, 0.045);
            --gc-danger: #dc2626;
            color: var(--gc-ink);
        }

        .dark .gc-root {
            --gc-card: #141e24;
            --gc-canvas: #10191e;
            --gc-muted-bg: #1b2830;
            --gc-hover: #1b2830;
            --gc-active: #1c3a47;
            --gc-border: #25343d;
            --gc-border-strong: #334652;
            --gc-ink: #e8eff4;
            --gc-muted: #93a7b4;
            --gc-accent: #22a6c7;
            --gc-accent-hover: #35b8d9;
            --gc-accent-soft: rgba(34, 166, 199, 0.18);
            --gc-accent-ink: #7dd3e8;
            --gc-out-bg: #134b60;
            --gc-out-border: #1b5f78;
            --gc-in-bg: #1b2830;
            --gc-in-border: #273842;
            --gc-quote-bg: rgba(0, 0, 0, 0.25);
            --gc-danger: #f87171;
        }

        /* Two separate floating rounded cards, matching GOWA /#/chats */
        .gc-grid {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            gap: 14px;
            height: calc(100vh - 9.75rem);
            min-height: 460px;
            max-width: 100%;
            overflow: hidden;
        }

        @media (max-width: 960px) {
            .gc-grid {
                grid-template-columns: 1fr;
                height: auto;
                overflow: visible;
            }
            .gc-left {
                max-height: 360px;
            }
            .gc-right {
                height: 70vh;
                min-height: 480px;
            }
        }

        .gc-card {
            display: flex;
            flex-direction: column;
            min-height: 0;
            min-width: 0;
            background: var(--gc-card);
            border: 1px solid var(--gc-border);
            border-radius: 14px;
            overflow: hidden;
        }

        /* Left Sidebar Card */
        .gc-left-top {
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-shrink: 0;
        }

        .gc-search {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 9999px;
            border: 1px solid var(--gc-border-strong);
            background: var(--gc-card);
            min-width: 0;
        }

        .gc-search input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            font-size: 12.5px;
            color: var(--gc-ink);
        }

        .gc-search input::placeholder {
            color: var(--gc-muted);
        }

        .gc-left-controls {
            display: flex;
            align-items: center;
            gap: 6px;
            min-width: 0;
        }

        .gc-pill-select {
            flex: 1;
            min-width: 0;
            padding: 5px 10px;
            border-radius: 9999px;
            border: 1px solid var(--gc-border-strong);
            background: var(--gc-card);
            color: var(--gc-ink);
            font-size: 12px;
            outline: none;
            cursor: pointer;
        }

        .gc-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 11px;
            border-radius: 9999px;
            border: 1px solid var(--gc-border-strong);
            background: var(--gc-card);
            color: var(--gc-ink);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .gc-pill-btn:hover {
            background: var(--gc-hover);
        }

        .gc-pill-btn.active {
            background: var(--gc-accent-soft);
            border-color: var(--gc-accent);
            color: var(--gc-accent-ink);
        }

        .gc-list-wrap {
            flex: 1;
            min-height: 0;
            margin: 0 12px;
            border: 1px solid var(--gc-border);
            border-radius: 12px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .gc-chat-row {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 11px;
            border: none;
            border-bottom: 1px solid var(--gc-border);
            background: transparent;
            text-align: left;
            cursor: pointer;
            color: inherit;
            min-width: 0;
            transition: background 0.12s ease;
        }

        .gc-chat-row:last-child {
            border-bottom: none;
        }

        .gc-chat-row:hover {
            background: var(--gc-hover);
        }

        .gc-chat-row.active {
            background: var(--gc-active);
        }

        .gc-avatar {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            background: var(--gc-accent-soft);
            color: var(--gc-accent-ink);
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .gc-row-body {
            flex: 1;
            min-width: 0;
        }

        .gc-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            min-width: 0;
        }

        .gc-row-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--gc-ink);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .gc-row-date {
            font-size: 11px;
            color: var(--gc-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .gc-unread {
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9999px;
            background: var(--gc-accent);
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .gc-left-foot {
            padding: 8px 14px;
            font-size: 11.5px;
            color: var(--gc-muted);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        /* Right Chat Card */
        .gc-head {
            padding: 11px 16px;
            border-bottom: 1px solid var(--gc-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-shrink: 0;
            min-width: 0;
        }

        .gc-head-id {
            min-width: 0;
            flex: 1;
        }

        .gc-head-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--gc-ink);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .gc-head-sub {
            font-size: 11.5px;
            color: var(--gc-muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .gc-head-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .gc-more-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .gc-more-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            min-width: 196px;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid var(--gc-border-strong);
            background: var(--gc-card);
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.14);
            z-index: 40;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .dark .gc-more-menu {
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.45);
        }

        .gc-more-item {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--gc-ink);
            font-size: 12px;
            font-weight: 500;
            text-align: left;
            cursor: pointer;
        }

        .gc-more-item:hover {
            background: var(--gc-hover);
        }

        .gc-more-item.active {
            background: var(--gc-accent-soft);
            color: var(--gc-accent-ink);
            font-weight: 600;
        }

        .gc-label-strip {
            padding: 5px 16px;
            border-bottom: 1px solid var(--gc-border);
            background: var(--gc-muted-bg);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .gc-toolbar {
            padding: 7px 16px;
            border-bottom: 1px solid var(--gc-border);
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            min-width: 0;
        }

        .gc-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--gc-muted);
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .gc-toggle input {
            accent-color: var(--gc-accent);
            cursor: pointer;
        }

        /* Inner bordered message frame (matches GOWA) */
        .gc-thread-frame {
            flex: 1;
            min-height: 0;
            margin: 12px 16px 8px;
            border: 1px solid var(--gc-border);
            border-radius: 12px;
            background: var(--gc-canvas);
            overflow-y: auto;
            overflow-x: hidden;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .gc-day {
            display: flex;
            justify-content: center;
            margin: 4px 0;
        }

        .gc-day span {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 11px;
            border-radius: 9999px;
            background: var(--gc-muted-bg);
            color: var(--gc-muted);
        }

        .gc-msg {
            display: flex;
            flex-direction: column;
            min-width: 0;
            max-width: 100%;
        }

        .gc-msg.out {
            align-items: flex-end;
        }

        .gc-msg.in {
            align-items: flex-start;
        }

        .gc-bubble {
            max-width: min(74%, 560px);
            padding: 9px 13px 7px;
            border-radius: 13px;
            font-size: 13.5px;
            line-height: 1.48;
            word-break: break-word;
            overflow-wrap: anywhere;
            box-sizing: border-box;
        }

        .gc-bubble.in {
            background: var(--gc-in-bg);
            border: 1px solid var(--gc-in-border);
        }

        .gc-bubble.out {
            background: var(--gc-out-bg);
            border: 1px solid var(--gc-out-border);
        }

        .gc-bubble.sticker {
            background: transparent;
            border: none;
            padding: 2px;
        }

        .gc-bubble.revoked {
            border: 1px dashed var(--gc-danger);
        }

        .gc-bubble.note {
            background: #fef9c3;
            border: 1px solid #facc15;
            color: #422006;
        }

        .dark .gc-bubble.note {
            background: rgba(234, 179, 8, 0.16);
            border: 1px solid rgba(250, 204, 21, 0.4);
            color: #fef08a;
        }

        .gc-sender {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--gc-accent-ink);
            margin-bottom: 3px;
        }

        .gc-quote {
            padding: 6px 10px;
            margin-bottom: 6px;
            border-radius: 8px;
            border-left: 3px solid var(--gc-accent);
            background: var(--gc-quote-bg);
            font-size: 12px;
            color: var(--gc-ink);
        }

        .gc-quote-sender {
            font-size: 11px;
            font-weight: 700;
            color: var(--gc-accent-ink);
            margin-bottom: 1px;
        }

        .gc-media-img {
            display: block;
            max-width: 100%;
            max-height: 240px;
            border-radius: 8px;
            object-fit: cover;
        }

        .gc-media-sticker {
            display: block;
            max-width: 136px;
            max-height: 136px;
            object-fit: contain;
        }

        .gc-msg-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 5px;
            font-size: 10.5px;
            color: var(--gc-muted);
        }

        .gc-actions {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            margin-right: auto;
        }

        .gc-act {
            background: var(--gc-muted-bg);
            border: 1px solid var(--gc-border);
            border-radius: 6px;
            padding: 1px 6px;
            font-size: 10.5px;
            font-weight: 600;
            color: var(--gc-muted);
            cursor: pointer;
            line-height: 1.5;
        }

        .gc-act:hover {
            border-color: var(--gc-accent);
            color: var(--gc-accent-ink);
        }

        .gc-act.danger:hover {
            border-color: var(--gc-danger);
            color: var(--gc-danger);
        }

        .gc-reactions {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            margin-top: 3px;
        }

        .gc-reaction {
            font-size: 11.5px;
            padding: 1px 6px;
            border-radius: 9999px;
            background: var(--gc-card);
            border: 1px solid var(--gc-border);
        }

        .gc-thread-status {
            padding: 0 16px 6px;
            font-size: 11.5px;
            color: var(--gc-muted);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        /* Slim Composer */
        .gc-composer {
            padding: 8px 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex-shrink: 0;
        }

        .gc-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 10px;
            border-radius: 8px;
            border-left: 3px solid var(--gc-accent);
            background: var(--gc-muted-bg);
            font-size: 12px;
        }

        .gc-composer-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .gc-compose-input {
            flex: 1;
            min-width: 0;
            padding: 8px 14px;
            border-radius: 9999px;
            border: 1px solid var(--gc-border-strong);
            background: var(--gc-card);
            color: var(--gc-ink);
            font-size: 13px;
            outline: none;
        }

        .gc-compose-input:focus {
            border-color: var(--gc-accent);
        }

        .gc-send {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 16px;
            border-radius: 9999px;
            border: none;
            background: var(--gc-accent);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            flex-shrink: 0;
        }

        .gc-send:hover {
            background: var(--gc-accent-hover);
        }

        .gc-empty {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 24px;
            text-align: center;
            color: var(--gc-muted);
            font-size: 13px;
        }

        .wa-text strong {
            font-weight: 700;
        }
        .wa-text em {
            font-style: italic;
        }
        .wa-text del {
            text-decoration: line-through;
            opacity: 0.82;
        }
        .wa-text code.wa-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.9em;
            background: rgba(15, 23, 42, 0.08);
            padding: 1px 5px;
            border-radius: 4px;
        }
        .dark .wa-text code.wa-code {
            background: rgba(255, 255, 255, 0.14);
        }
        .wa-text pre.wa-pre {
            margin: 4px 0;
            padding: 8px 10px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.07);
            overflow-x: auto;
            font-size: 0.86em;
            white-space: pre-wrap;
        }
        .dark .wa-text pre.wa-pre {
            background: rgba(255, 255, 255, 0.1);
        }
        .wa-text a.wa-link {
            color: var(--gc-accent-ink);
            text-decoration: underline;
            word-break: break-all;
        }
    </style>

    @php
        $tz = config('wagateway.display_timezone', 'Asia/Jakarta');
        $conversationsList = $this->conversations;
        $totalUnread = (int) $conversationsList->sum('unread_count');
        $makeInitial = function (?string $name, string $fallback): string {
            $source = trim((string) ($name ?: $fallback));
            return mb_strtoupper(mb_substr($source, 0, 1));
        };
        $formatDate = function ($dt) use ($tz): string {
            if (! $dt) {
                return '';
            }
            return $dt->copy()->timezone($tz)->format('d M Y, H:i');
        };
    @endphp

    <div class="gc-root" wire:poll.visible.6s>
        <div class="gc-grid">
            {{-- LEFT FLOATING CARD: Chats List --}}
            <aside class="gc-card gc-left">
                <div class="gc-left-top">
                    <div class="gc-search">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--gc-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari percakapan..." />
                    </div>

                    <div class="gc-left-controls">
                        <select class="gc-pill-select" wire:model.live="filter">
                            <option value="all">Semua chat</option>
                            <option value="pinned">Disematkan (Pin)</option>
                            <option value="mine">Ditugaskan ke saya</option>
                            <option value="unassigned">Belum ada CS</option>
                            <option value="groups">Grup saja</option>
                            <option value="open">Status: Open</option>
                            <option value="resolved">Status: Selesai</option>
                            <option value="archived">Arsip</option>
                        </select>
                        <button type="button" wire:click="toggleNewContactPanel" class="gc-pill-btn {{ $showNewContactPanel ? 'active' : '' }}" title="Tambah kontak & mulai chat">
                            + Kontak
                        </button>
                        <a href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}" class="gc-pill-btn" title="Kelola Agen CS">
                            CS
                        </a>
                    </div>

                    @php
                        $allDevicesList = $this->allDevices;
                        $availableLabels = $this->availableLabels;
                    @endphp
                    @if ($allDevicesList->count() > 1 || $availableLabels !== [])
                        <div class="gc-left-controls">
                            @if ($allDevicesList->count() > 1)
                                <select class="gc-pill-select" wire:model.live="deviceFilter" title="Filter perangkat">
                                    <option value="">Semua perangkat</option>
                                    @foreach ($allDevicesList as $devOpt)
                                        <option value="{{ $devOpt->id }}">{{ $devOpt->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @if ($availableLabels !== [])
                                <select class="gc-pill-select" wire:model.live="labelFilter" title="Filter label">
                                    <option value="">Semua label</option>
                                    @foreach ($availableLabels as $lblOpt)
                                        <option value="{{ $lblOpt }}">{{ $lblOpt }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    @endif

                    @if ($showNewContactPanel)
                        @php
                            $connectedDevices = $this->connectedDevices;
                        @endphp
                        <form wire:submit="addNewContact" style="padding: 9px; border-radius: 10px; border: 1px solid var(--gc-border); background: var(--gc-muted-bg); display: flex; flex-direction: column; gap: 6px;">
                            <div style="font-size: 11.5px; font-weight: 700; color: var(--gc-ink);">Tambah Kontak Baru</div>
                            <input type="text" wire:model="newContactName" class="gc-compose-input" style="padding: 5px 10px; font-size: 12px;" placeholder="Nama kontak" required />
                            <input type="text" wire:model="newContactPhone" class="gc-compose-input" style="padding: 5px 10px; font-size: 12px;" placeholder="081234567890" required />
                            @if ($connectedDevices->count() > 1)
                                <select wire:model="newContactDeviceId" class="gc-pill-select" style="width: 100%;">
                                    @foreach ($connectedDevices as $cd)
                                        <option value="{{ $cd->id }}">{{ $cd->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <div style="display: flex; align-items: center; gap: 6px; justify-content: flex-end;">
                                <button type="button" wire:click="toggleNewContactPanel" class="gc-act danger" style="padding: 4px 9px;">Batal</button>
                                <button type="submit" class="gc-send" style="padding: 5px 12px; font-size: 12px;">Simpan &amp; Chat</button>
                            </div>
                        </form>
                    @endif
                </div>

                <div class="gc-list-wrap">
                    @forelse ($conversationsList as $conv)
                        @php
                            $convName = $conv->contact_name ?: $conv->phone_number;
                        @endphp
                        <button
                            type="button"
                            wire:key="conv-{{ $conv->id }}"
                            wire:click="selectConversation('{{ $conv->id }}')"
                            class="gc-chat-row {{ $selectedConversationId === $conv->id ? 'active' : '' }}"
                        >
                            <div class="gc-avatar">{{ $makeInitial($conv->contact_name, $conv->phone_number) }}</div>
                            <div class="gc-row-body">
                                <div class="gc-row-top">
                                    <span class="gc-row-name">
                                        @if ($conv->is_pinned) &#128204; @endif
                                        @if ($conv->is_muted) &#128263; @endif
                                        {{ $convName }}
                                    </span>
                                    @if ($conv->unread_count > 0)
                                        <span class="gc-unread">{{ $conv->unread_count }}</span>
                                    @endif
                                </div>
                                <div class="gc-row-date">
                                    {{ $formatDate($conv->last_message_at) }}
                                    @if ($conv->is_group) &bull; Grup @endif
                                    @if (is_array($conv->labels) && $conv->labels !== [])
                                        &bull; {{ implode(', ', array_slice($conv->labels, 0, 2)) }}
                                    @endif
                                </div>
                            </div>
                        </button>
                    @empty
                        <div class="gc-empty">Belum ada percakapan.</div>
                    @endforelse
                </div>

                <div class="gc-left-foot">
                    <span>{{ $conversationsList->count() }} percakapan</span>
                    @if ($totalUnread > 0)
                        <span style="color: var(--gc-accent-ink); font-weight: 600;">{{ $totalUnread }} belum dibaca</span>
                    @endif
                </div>
            </aside>

            {{-- RIGHT FLOATING CARD: Active Thread --}}
            <section class="gc-card gc-right">
                @if ($this->selectedConversation)
                    @php
                        $active = $this->selectedConversation;
                        $activeName = $active->contact_name ?: $active->phone_number;
                        $threadData = $this->threadData;
                        $threadMessages = $threadData['messages'];
                        $messagesByWaId = $threadData['messagesByWaId'];
                        $hasMoreMessages = $threadData['hasMore'];
                        $lastDateKey = null;
                    @endphp

                    <header class="gc-head">
                        <div class="gc-head-id">
                            <div class="gc-head-name">
                                @if ($active->is_pinned) <span title="Chat disematkan">&#128204;</span> @endif
                                @if ($active->is_muted) <span title="Notifikasi dibisukan">&#128263;</span> @endif
                                <span>{{ $activeName }}</span>
                                @if ($active->is_group)
                                    <span class="gw-badge gw-badge-info">GRUP</span>
                                @endif
                                @if ($active->auto_download_media)
                                    <span class="gw-badge gw-badge-ok" title="Auto download & simpan permanen aktif">Auto Media</span>
                                @endif
                                @if ($active->is_archived)
                                    <span class="gw-badge gw-badge-warn">ARSIP</span>
                                @endif
                            </div>
                            <div class="gc-head-sub">
                                {{ $active->phone_number }} &bull; {{ $active->device?->name ?? '-' }}
                            </div>
                        </div>

                        <div class="gc-head-actions">
                            <select class="gc-pill-select" style="flex: 0 0 auto; max-width: 148px;" wire:change="assignAgent($event.target.value)">
                                <option value="">Belum ada CS</option>
                                @foreach ($this->agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                        CS: {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>

                            <select class="gc-pill-select" style="flex: 0 0 auto;" wire:change="changeStatus($event.target.value)">
                                <option value="open" @selected($active->status === 'open')>Open</option>
                                <option value="pending" @selected($active->status === 'pending')>Pending</option>
                                <option value="resolved" @selected($active->status === 'resolved')>Selesai</option>
                            </select>

                            <div class="gc-more-wrap" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="gc-pill-btn"
                                    :class="{ 'active': open }"
                                    style="padding: 5px 10px;"
                                    title="Aksi lainnya (Pin, Mute, Arsip, Auto Media, Kontak)"
                                    aria-label="Aksi percakapan lainnya"
                                >
                                    &ctdot;
                                </button>

                                <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="gc-more-menu">
                                    <button type="button" wire:click="togglePin" @click="open = false" class="gc-more-item {{ $active->is_pinned ? 'active' : '' }}">
                                        <span>{{ $active->is_pinned ? 'Lepas Sematan (Unpin)' : 'Sematkan Chat (Pin)' }}</span>
                                        <span>&#128204;</span>
                                    </button>
                                    <button type="button" wire:click="toggleMute" @click="open = false" class="gc-more-item {{ $active->is_muted ? 'active' : '' }}">
                                        <span>{{ $active->is_muted ? 'Bunyikan Notifikasi' : 'Bisukan Notifikasi' }}</span>
                                        <span>{{ $active->is_muted ? '🔔' : '🔇' }}</span>
                                    </button>
                                    <button type="button" wire:click="toggleArchive" @click="open = false" class="gc-more-item {{ $active->is_archived ? 'active' : '' }}">
                                        <span>{{ $active->is_archived ? 'Keluarkan dari Arsip' : 'Arsipkan Chat' }}</span>
                                        <span>&#128451;</span>
                                    </button>
                                    <button type="button" wire:click="markUnread" @click="open = false" class="gc-more-item">
                                        <span>Tandai Belum Dibaca</span>
                                        <span>&#9679;</span>
                                    </button>
                                    <button type="button" wire:click="toggleAutoDownloadMedia" @click="open = false" class="gc-more-item {{ $active->auto_download_media ? 'active' : '' }}">
                                        <span>Auto Download Media</span>
                                        <strong>{{ $active->auto_download_media ? 'ON' : 'OFF' }}</strong>
                                    </button>
                                    @if (! $active->is_group)
                                        <div style="height: 1px; background: var(--gc-border); margin: 3px 4px;"></div>
                                        <button type="button" wire:click="toggleEditContactPanel" @click="open = false" class="gc-more-item {{ $showEditContactPanel ? 'active' : '' }}">
                                            <span>{{ $active->contact_id ? 'Ubah Nama Kontak' : 'Simpan ke Kontak' }}</span>
                                            <span>&#9998;</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </header>

                    @if ($showEditContactPanel && ! $active->is_group)
                        <form wire:submit="saveActiveContact" class="gc-toolbar" style="background: var(--gc-muted-bg);">
                            <span style="font-size: 12px; font-weight: 600; white-space: nowrap; color: var(--gc-ink);">Nama Kontak:</span>
                            <input type="text" wire:model="editContactName" class="gc-compose-input" style="padding: 5px 11px; font-size: 12.5px;" placeholder="Masukkan nama untuk {{ $active->phone_number }}" required />
                            <button type="submit" class="gc-send" style="padding: 5px 13px; font-size: 12px;">Simpan</button>
                            <button type="button" wire:click="toggleEditContactPanel" class="gc-act danger" style="padding: 4px 9px;">Batal</button>
                        </form>
                    @endif

                    <div class="gc-toolbar" x-data="{ showLabelInput: false }">
                        <div class="gc-search" style="flex: 1; min-width: 120px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--gc-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" wire:model.live.debounce.250ms="threadSearch" placeholder="Cari pesan..." />
                        </div>
                        <label class="gc-toggle">
                            <input type="checkbox" wire:model.live="mediaOnly" />
                            <span>Media</span>
                        </label>
                        @if ($mediaOnly)
                            <select class="gc-pill-select" style="flex: 0 0 auto; padding: 3px 8px;" wire:model.live="mediaTypeFilter">
                                <option value="all">Semua</option>
                                <option value="image">Foto</option>
                                <option value="video">Video</option>
                                <option value="audio">Audio</option>
                                <option value="document">Dokumen</option>
                            </select>
                        @endif
                        <label class="gc-toggle">
                            <input type="checkbox" wire:model.live="revokedOrEditedOnly" />
                            <span>Hapus/Edit</span>
                        </label>
                        <button type="button" @click="showLabelInput = !showLabelInput" class="gc-pill-btn" :class="{ 'active': showLabelInput }" style="padding: 4px 9px; font-size: 11.5px;" title="Tambah label percakapan">
                            + Label
                        </button>
                        <div style="display: inline-flex; align-items: center; gap: 5px; flex-shrink: 0;">
                            <select class="gc-pill-select" style="flex: 0 0 auto; padding: 4px 7px; font-size: 11.5px;" wire:model="syncHistoryCount" title="Jumlah pesan lama yang diminta">
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="200">200</option>
                            </select>
                            <button
                                type="button"
                                wire:click="syncChatHistory"
                                wire:loading.attr="disabled"
                                wire:target="syncChatHistory"
                                class="gc-pill-btn"
                                style="padding: 4px 10px; font-size: 11.5px;"
                                title="Tarik pesan lebih lama dari HP untuk kontak/chat yang sedang dibuka"
                            >
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                    <path d="M3 3v5h5"></path>
                                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                                    <path d="M16 16h5v5"></path>
                                </svg>
                                <span wire:loading.remove wire:target="syncChatHistory">Sync</span>
                                <span wire:loading wire:target="syncChatHistory">Meminta...</span>
                            </button>
                        </div>

                        <form x-show="showLabelInput" x-cloak @submit="showLabelInput = false" wire:submit="addLabel" style="display: inline-flex; align-items: center; gap: 4px; flex-shrink: 0;">
                            <input type="text" wire:model="newLabel" class="gc-compose-input" style="width: 112px; padding: 4px 9px; font-size: 11.5px;" placeholder="Nama label..." />
                            <button type="submit" class="gc-send" style="padding: 4px 9px; font-size: 11.5px;">Tambah</button>
                        </form>
                    </div>

                    @if (is_array($active->labels) && $active->labels !== [])
                        <div class="gc-label-strip">
                            <span style="font-size: 11px; color: var(--gc-muted); font-weight: 600;">Label:</span>
                            @foreach ($active->labels as $lbl)
                                <button type="button" wire:click="removeLabel('{{ $lbl }}')" class="gc-act" title="Klik untuk hapus label">{{ $lbl }} &times;</button>
                            @endforeach
                        </div>
                    @endif

                    <div
                        class="gc-thread-frame"
                        wire:key="thread-{{ $active->id }}"
                        x-data="{
                            lastHeight: 0,
                            scrollBottom(force = false) {
                                const el = this.$el;
                                const nearBottom = (el.scrollHeight - el.scrollTop - el.clientHeight) < 160;
                                if (force || nearBottom) {
                                    el.scrollTop = el.scrollHeight;
                                }
                                this.lastHeight = el.scrollHeight;
                            },
                            init() {
                                this.$nextTick(() => this.scrollBottom(true));
                                setTimeout(() => this.scrollBottom(true), 200);
                                const obs = new MutationObserver(() => {
                                    if (this.$el.scrollHeight !== this.lastHeight) {
                                        this.scrollBottom(false);
                                    }
                                });
                                obs.observe(this.$el, { childList: true, subtree: true });
                            }
                        }"
                        @wa-scroll-bottom.window="$nextTick(() => scrollBottom(true))"
                    >
                        @if ($hasMoreMessages)
                            <div style="display: flex; justify-content: center; margin-bottom: 4px;">
                                <button
                                    type="button"
                                    wire:click="loadOlderMessages"
                                    wire:loading.attr="disabled"
                                    wire:target="loadOlderMessages"
                                    class="gc-pill-btn"
                                >
                                    <span wire:loading.remove wire:target="loadOlderMessages">Muat pesan lebih lama</span>
                                    <span wire:loading wire:target="loadOlderMessages">Memuat...</span>
                                </button>
                            </div>
                        @endif

                        @forelse ($threadMessages as $msg)
                            @php
                                $msgLocal = $msg->created_at?->copy()->timezone($tz);
                                $dateKey = $msgLocal?->toDateString();
                                $showDay = $dateKey !== null && $dateKey !== $lastDateKey;
                                if ($showDay && $msgLocal) {
                                    $lastDateKey = $dateKey;
                                    $dayLabel = $msgLocal->isToday()
                                        ? 'Hari ini'
                                        : ($msgLocal->isYesterday() ? 'Kemarin' : $msgLocal->translatedFormat('d M Y'));
                                } else {
                                    $dayLabel = null;
                                }

                                $isOutbound = $msg->direction === 'outbound';
                                $mediaUrl = $msg->getMediaPreviewUrl();
                                $isSticker = $msg->isSticker() && $mediaUrl;
                                $meta = is_array($msg->metadata) ? $msg->metadata : [];
                                $reactionValues = (! empty($meta['reactions']) && is_array($meta['reactions']))
                                    ? array_filter($meta['reactions'], fn ($v) => is_string($v) && $v !== '')
                                    : [];

                                $quotedText = ! empty($meta['reply_text'])
                                    ? (string) $meta['reply_text']
                                    : (! empty($meta['quoted_text']) ? (string) $meta['quoted_text'] : null);
                                $quotedSender = ! empty($meta['reply_sender'])
                                    ? (string) $meta['reply_sender']
                                    : (! empty($meta['quoted_sender']) ? (string) $meta['quoted_sender'] : 'Balasan');

                                if (! empty($meta['quoted_message_id']) && $messagesByWaId->has($meta['quoted_message_id'])) {
                                    $refMsg = $messagesByWaId->get($meta['quoted_message_id']);
                                    if ($quotedText === null) {
                                        $quotedText = \Illuminate\Support\Str::limit((string) ($refMsg->body ?: "[{$refMsg->type}]"), 120);
                                    }
                                    $quotedSender = $refMsg->direction === 'outbound' ? 'Anda' : ($refMsg->sender_name ?: $refMsg->phone_number);
                                }

                                $isVideo = $mediaUrl && ($msg->type === 'video' || str_starts_with(strtolower((string) $msg->media_mime), 'video/'));
                                $isAudio = $mediaUrl && ($msg->type === 'audio' || str_starts_with(strtolower((string) $msg->media_mime), 'audio/'));
                            @endphp

                            @if ($showDay && $dayLabel)
                                <div class="gc-day"><span>{{ $dayLabel }}</span></div>
                            @endif

                            <div class="gc-msg {{ $isOutbound ? 'out' : 'in' }}" wire:key="msg-{{ $msg->id }}">
                                <div class="gc-bubble {{ $msg->is_internal_note ? 'note' : ($isOutbound ? 'out' : 'in') }} {{ $isSticker ? 'sticker' : '' }} {{ $msg->is_revoked ? 'revoked' : '' }}">
                                    @if ($msg->is_internal_note)
                                        <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;">
                                            Catatan Internal CS &bull; tidak dikirim ke WhatsApp
                                        </div>
                                    @endif
                                    @if ($isOutbound && $msg->user)
                                        <div class="gc-sender">{{ $msg->user->name }}</div>
                                    @elseif (! $isOutbound && $active->is_group && $msg->sender_name)
                                        <div class="gc-sender">{{ $msg->sender_name }}</div>
                                    @endif

                                    @if ($msg->is_revoked)
                                        <div style="font-size: 10.5px; font-weight: 700; color: var(--gc-danger); text-transform: uppercase; margin-bottom: 3px;">
                                            Dihapus {{ $msg->revoked_by ? 'oleh ' . $msg->revoked_by : 'pengirim' }} {{ $msg->revoked_at ? '(' . $msg->revoked_at->copy()->timezone($tz)->format('H:i') . ')' : '' }} &bull; tetap terbaca
                                        </div>
                                    @endif

                                    @if ($quotedText)
                                        <div class="gc-quote">
                                            <div class="gc-quote-sender">{{ $quotedSender }}</div>
                                            <div class="wa-text">{!! \App\Services\WhatsAppFormatter::toHtml($quotedText) !!}</div>
                                        </div>
                                    @endif

                                    @if ($isSticker)
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block;">
                                            <img src="{{ $mediaUrl }}" alt="Sticker" loading="lazy" decoding="async" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';" class="gc-media-sticker" />
                                            <span style="display: none; font-size: 12px; font-style: italic; color: var(--gc-muted);">[Sticker tidak tersedia]</span>
                                        </a>
                                    @elseif ($mediaUrl && $msg->isImage())
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block; margin-bottom: {{ $msg->body ? '5px' : '0' }};">
                                            <img src="{{ $mediaUrl }}" alt="{{ $msg->media_filename ?: 'Gambar' }}" loading="lazy" decoding="async" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';" class="gc-media-img" />
                                            <span style="display: none; font-size: 12px; font-style: italic; color: var(--gc-muted);">[Gambar tidak tersedia]</span>
                                        </a>
                                    @elseif ($isVideo)
                                        <video controls preload="none" style="max-width: 100%; max-height: 240px; border-radius: 8px; margin-bottom: {{ $msg->body ? '5px' : '0' }};">
                                            <source src="{{ $mediaUrl }}" type="{{ $msg->media_mime ?: 'video/mp4' }}">
                                        </video>
                                    @elseif ($isAudio)
                                        <audio controls preload="none" style="width: 230px; max-width: 100%; height: 34px;">
                                            <source src="{{ $mediaUrl }}" type="{{ $msg->media_mime ?: 'audio/ogg' }}">
                                        </audio>
                                    @elseif ($mediaUrl)
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 8px; background: var(--gc-quote-bg); font-size: 12.5px; font-weight: 600; text-decoration: none; color: inherit; margin-bottom: 4px;">
                                            &#128196; {{ $msg->media_filename ?: 'Dokumen' }}
                                        </a>
                                    @elseif ($msg->type === 'sticker')
                                        <div style="font-size: 12.5px; font-style: italic; color: var(--gc-muted);">[Sticker]</div>
                                    @elseif ($msg->type === 'image')
                                        <div style="font-size: 12.5px; font-style: italic; color: var(--gc-muted);">[Gambar]</div>
                                    @elseif ($msg->type === 'location')
                                        <div style="font-size: 12.5px; font-weight: 600;">&#128205; {{ $msg->body ?: 'Lokasi dibagikan' }}</div>
                                    @elseif ($msg->type === 'contact')
                                        <div style="font-size: 12.5px; font-weight: 600;">&#128100; {{ $msg->body ?: 'Kontak dibagikan' }}</div>
                                    @endif

                                    @if ($msg->body && ! in_array($msg->type, ['location', 'contact'], true))
                                        <div class="wa-text" style="white-space: pre-wrap;">{!! \App\Services\WhatsAppFormatter::toHtml($msg->body) !!}</div>
                                    @endif

                                    @if (! empty($meta['media_download_error']))
                                        <div style="margin-top: 4px; font-size: 11px; color: var(--gc-danger); font-weight: 600;">
                                            Media gagal diunduh: {{ $meta['media_download_error'] }}
                                        </div>
                                    @endif

                                    @if (! empty($meta['media_size']))
                                        <div style="margin-top: 2px; font-size: 10.5px; color: var(--gc-muted);">
                                            Ukuran: {{ number_format(((int) $meta['media_size']) / 1048576, 2) }} MB
                                        </div>
                                    @endif

                                    @if (! empty($meta['edit_history']) && is_array($meta['edit_history']))
                                        <details style="margin-top: 4px; padding: 4px 8px; border-radius: 6px; background: var(--gc-quote-bg); font-size: 11px; color: var(--gc-muted);">
                                            <summary style="cursor: pointer; font-weight: 600;">Riwayat edit ({{ count($meta['edit_history']) }} versi sebelumnya)</summary>
                                            @foreach ($meta['edit_history'] as $ver)
                                                <div style="margin-top: 3px; border-top: 1px solid var(--gc-border); padding-top: 2px;">
                                                    <span class="wa-text">{!! \App\Services\WhatsAppFormatter::toHtml((string) ($ver['body'] ?? '')) !!}</span>
                                                </div>
                                            @endforeach
                                        </details>
                                    @elseif (! empty($meta['original_body']) && (string) $meta['original_body'] !== (string) $msg->body)
                                        <div style="margin-top: 4px; padding: 4px 8px; border-radius: 6px; background: var(--gc-quote-bg); font-size: 11px; color: var(--gc-muted);">
                                            <strong>Teks awal:</strong> <span class="wa-text">{!! \App\Services\WhatsAppFormatter::toHtml((string) $meta['original_body']) !!}</span>
                                        </div>
                                    @endif

                                    <div class="gc-msg-meta">
                                        @if ($msg->wa_message_id && ! $msg->is_revoked && ! $msg->is_internal_note)
                                            <div class="gc-actions">
                                                <button type="button" wire:click="setReplyTo('{{ $msg->id }}')" class="gc-act">Balas</button>
                                                <button type="button" wire:click="startForward('{{ $msg->id }}')" class="gc-act">Teruskan</button>
                                                <button type="button" wire:click="reactToMessage('{{ $msg->id }}', '👍')" class="gc-act">👍</button>
                                                <button type="button" wire:click="reactToMessage('{{ $msg->id }}', '❤️')" class="gc-act">❤️</button>
                                                @if ($isOutbound && $msg->type === 'text')
                                                    <button type="button" wire:click="startEdit('{{ $msg->id }}')" class="gc-act">Edit</button>
                                                @endif
                                                @if ($isOutbound)
                                                    <button type="button" wire:click="revokeMessage('{{ $msg->id }}')" class="gc-act danger">Hapus</button>
                                                @endif
                                            </div>
                                        @endif

                                        @if (! empty($meta['edited']))
                                            <span style="font-style: italic;">diedit</span>
                                        @endif
                                        <span>{{ $msgLocal?->format('d M Y, H:i') }}</span>
                                        @if ($isOutbound)
                                            @if ($msg->status === 'read')
                                                <span style="color: #0284c7; font-weight: 700;">&#10003;&#10003;</span>
                                            @elseif ($msg->status === 'delivered')
                                                <span style="font-weight: 700;">&#10003;&#10003;</span>
                                            @elseif ($msg->status === 'sent')
                                                <span style="font-weight: 700;">&#10003;</span>
                                            @elseif ($msg->status === 'failed')
                                                <span title="{{ $msg->error_message }}" style="color: var(--gc-danger); font-weight: 800;">!</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                @if ($reactionValues !== [])
                                    <div class="gc-reactions">
                                        @foreach (array_count_values($reactionValues) as $emoji => $count)
                                            <span class="gc-reaction">{{ $emoji }}{{ $count > 1 ? ' ' . $count : '' }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="gc-empty">Belum ada pesan yang cocok.</div>
                        @endforelse
                    </div>

                    <div class="gc-thread-status">
                        <span>{{ $hasMoreMessages ? $threadMessages->count() . ' pesan terbaru ditampilkan' : $threadMessages->count() . ' pesan ditampilkan' }}</span>
                        <span>Zona waktu: GMT+7 (WIB)</span>
                    </div>

                    {{-- COMPOSER --}}
                    @if ($forwardingMessageId)
                        <form wire:submit="submitForward" class="gc-composer">
                            <div class="gc-banner">
                                <span><strong>Teruskan pesan</strong> — pilih percakapan atau ketik nomor/JID grup</span>
                                <button type="button" wire:click="cancelForward" class="gc-act danger">Batal</button>
                            </div>
                            <div class="gc-composer-bar">
                                <select class="gc-pill-select" style="max-width: 240px;" wire:change="$set('forwardTo', $event.target.value)">
                                    <option value="">-- Pilih dari chat --</option>
                                    @foreach ($conversationsList as $fc)
                                        <option value="{{ $fc->phone_number }}">{{ $fc->contact_name ?: $fc->phone_number }}</option>
                                    @endforeach
                                </select>
                                <input type="text" wire:model="forwardTo" class="gc-compose-input" placeholder="081234567890 atau @g.us" required />
                                <button type="submit" class="gc-send">Kirim</button>
                            </div>
                        </form>
                    @elseif ($editingMessageId)
                        <form wire:submit="saveEdit" class="gc-composer">
                            <div class="gc-banner" style="border-left-color: #d97706;">
                                <span><strong>Mengedit pesan terkirim</strong></span>
                                <button type="button" wire:click="cancelEdit" class="gc-act danger">Batal</button>
                            </div>
                            <div class="gc-composer-bar">
                                <input type="text" wire:model="editingText" class="gc-compose-input" placeholder="Tulis teks revisi..." required />
                                <button type="submit" class="gc-send">Simpan</button>
                            </div>
                        </form>
                    @else
                        <form wire:submit="sendReply" class="gc-composer">
                            @if ($specialPanel !== '')
                                <div style="padding: 8px 10px; border-radius: 10px; border: 1px solid var(--gc-border); background: var(--gc-muted-bg); display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                    @if ($specialPanel === 'location')
                                        <input type="text" wire:model="locLat" class="gc-compose-input" style="max-width: 130px; padding: 5px 10px;" placeholder="Latitude" />
                                        <input type="text" wire:model="locLng" class="gc-compose-input" style="max-width: 130px; padding: 5px 10px;" placeholder="Longitude" />
                                        <input type="text" wire:model="locName" class="gc-compose-input" style="padding: 5px 10px;" placeholder="Nama tempat" />
                                    @elseif ($specialPanel === 'contact')
                                        <input type="text" wire:model="contactName" class="gc-compose-input" style="padding: 5px 10px;" placeholder="Nama kontak" />
                                        <input type="text" wire:model="contactPhone" class="gc-compose-input" style="padding: 5px 10px;" placeholder="0812xxxx" />
                                    @elseif ($specialPanel === 'poll')
                                        <input type="text" wire:model="pollQuestion" class="gc-compose-input" style="padding: 5px 10px;" placeholder="Pertanyaan poll" />
                                        <input type="text" wire:model="pollOptions" class="gc-compose-input" style="padding: 5px 10px;" placeholder="Opsi pisah ; (Ya; Tidak)" />
                                    @endif
                                    <button type="button" wire:click="sendSpecialMessage" class="gc-pill-btn active">Kirim</button>
                                    <button type="button" wire:click="toggleSpecialPanel('{{ $specialPanel }}')" class="gc-act danger">Tutup</button>
                                </div>
                            @endif

                            @if ($showExtraComposer)
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                    <label class="gc-pill-btn">
                                        &#128206; File
                                        <input type="file" wire:model="attachment" style="display: none;" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip" />
                                    </label>
                                    <button type="button" wire:click="toggleSpecialPanel('location')" class="gc-pill-btn {{ $specialPanel === 'location' ? 'active' : '' }}">Lokasi</button>
                                    <button type="button" wire:click="toggleSpecialPanel('contact')" class="gc-pill-btn {{ $specialPanel === 'contact' ? 'active' : '' }}">Kontak</button>
                                    <button type="button" wire:click="toggleSpecialPanel('poll')" class="gc-pill-btn {{ $specialPanel === 'poll' ? 'active' : '' }}">Poll</button>
                                    <input type="url" wire:model="replyMediaUrl" class="gc-compose-input" style="padding: 5px 10px; min-width: 170px;" placeholder="Atau tempel URL media..." />
                                </div>
                            @endif

                            @if ($replyToWaId)
                                <div class="gc-banner">
                                    <span class="wa-text" style="min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <strong>Membalas:</strong> {!! \App\Services\WhatsAppFormatter::toHtml($replyToPreview) !!}
                                    </span>
                                    <button type="button" wire:click="cancelReply" class="gc-act danger">Batal</button>
                                </div>
                            @endif

                            @if ($attachment)
                                <div class="gc-banner">
                                    <span>&#128206; {{ method_exists($attachment, 'getClientOriginalName') ? $attachment->getClientOriginalName() : 'File terpilih' }}</span>
                                    <button type="button" wire:click="$set('attachment', null)" class="gc-act danger">Hapus</button>
                                </div>
                            @endif

                            @php
                                $quickRepliesList = $this->quickReplies;
                            @endphp
                            <div class="gc-composer-bar">
                                <button type="button" wire:click="$toggle('showExtraComposer')" class="gc-pill-btn {{ $showExtraComposer ? 'active' : '' }}" title="Lampiran, Lokasi, Kontak, Poll" style="padding: 8px 11px;">+</button>
                                <button type="button" wire:click="$toggle('internalNoteMode')" class="gc-pill-btn {{ $internalNoteMode ? 'active' : '' }}" title="Toggle catatan internal CS (tidak dikirim ke WhatsApp)" style="padding: 8px 10px;">
                                    {{ $internalNoteMode ? 'Catatan' : 'WA' }}
                                </button>
                                @if ($quickRepliesList->isNotEmpty() && ! $internalNoteMode)
                                    <select class="gc-pill-select" style="flex: 0 0 auto; max-width: 145px;" wire:change="applyQuickReply($event.target.value); $event.target.value = '';">
                                        <option value="">/template</option>
                                        @foreach ($quickRepliesList as $qr)
                                            <option value="{{ $qr->id }}">/{{ $qr->shortcut }} - {{ $qr->title }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <input type="text" wire:model="replyText" class="gc-compose-input" placeholder="{{ $internalNoteMode ? 'Tulis catatan internal khusus tim CS...' : 'Ketik pesan...' }}" />
                                <button type="submit" class="gc-send">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path>
                                    </svg>
                                    <span>{{ $internalNoteMode ? 'Simpan' : 'Kirim' }}</span>
                                </button>
                            </div>

                            @error('attachment')
                                <div style="color: var(--gc-danger); font-size: 11.5px; font-weight: 600;">{{ $message }}</div>
                            @enderror
                        </form>
                    @endif
                @else
                    <div class="gc-empty">
                        <div style="font-size: 15px; font-weight: 700; color: var(--gc-ink);">Pilih Percakapan</div>
                        <div>Pilih chat di panel kiri untuk melihat riwayat pesan, kutipan balasan, media, dan membalas pelanggan.</div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>
