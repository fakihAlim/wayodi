<x-filament-panels::page>
    <style>
        .wa-inbox {
            --wa-bg-shell: #ffffff;
            --wa-bg-sidebar: #ffffff;
            --wa-bg-header: #f0f2f5;
            --wa-bg-chat: #efeae2;
            --wa-bg-chat-dot: rgba(11, 20, 26, 0.045);
            --wa-bg-hover: #f5f6f6;
            --wa-bg-active: #e9f5f1;
            --wa-bg-in: #ffffff;
            --wa-bg-out: #d9fdd3;
            --wa-bg-quote: rgba(11, 20, 26, 0.055);
            --wa-bg-chip: #f0f2f5;
            --wa-bg-input: #ffffff;
            --wa-bg-pill: rgba(255, 255, 255, 0.92);
            --wa-border: #e9edef;
            --wa-text: #111b21;
            --wa-text-muted: #667781;
            --wa-accent: #0e7490;
            --wa-accent-hover: #0c627a;
            --wa-tick-read: #53bdeb;
            --wa-tick-muted: #8696a0;
            --wa-danger: #dc2626;
            --wa-shadow-bubble: 0 1px 0.5px rgba(11, 20, 26, 0.13);
            color: var(--wa-text);
            font-family: inherit;
        }

        .dark .wa-inbox {
            --wa-bg-shell: #111b21;
            --wa-bg-sidebar: #111b21;
            --wa-bg-header: #202c33;
            --wa-bg-chat: #0b141a;
            --wa-bg-chat-dot: rgba(233, 237, 239, 0.035);
            --wa-bg-hover: #202c33;
            --wa-bg-active: #2a3942;
            --wa-bg-in: #202c33;
            --wa-bg-out: #005c4b;
            --wa-bg-quote: rgba(0, 0, 0, 0.22);
            --wa-bg-chip: #202c33;
            --wa-bg-input: #2a3942;
            --wa-bg-pill: #182229;
            --wa-border: #222d34;
            --wa-text: #e9edef;
            --wa-text-muted: #8696a0;
            --wa-accent: #22a6c7;
            --wa-accent-hover: #35b8d9;
            --wa-tick-read: #53bdeb;
            --wa-tick-muted: #99aeb8;
            --wa-danger: #f87171;
            --wa-shadow-bubble: 0 1px 0.5px rgba(0, 0, 0, 0.28);
        }

        .wa-shell {
            display: grid;
            grid-template-columns: 340px 1fr;
            height: calc(100vh - 11.5rem);
            min-height: 600px;
            max-height: 860px;
            background: var(--wa-bg-shell);
            border: 1px solid var(--wa-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
        }

        @media (max-width: 900px) {
            .wa-shell {
                grid-template-columns: 1fr;
                height: auto;
                max-height: none;
            }
            .wa-sidebar {
                max-height: 360px;
                border-right: none !important;
                border-bottom: 1px solid var(--wa-border);
            }
            .wa-messages {
                min-height: 380px;
                max-height: 520px;
            }
        }

        .wa-sidebar {
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: var(--wa-bg-sidebar);
            border-right: 1px solid var(--wa-border);
        }

        .wa-sidebar-header {
            padding: 12px 14px;
            background: var(--wa-bg-header);
            border-bottom: 1px solid var(--wa-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .wa-sidebar-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 700;
            color: var(--wa-text);
        }

        .wa-badge-count {
            background: var(--wa-accent);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 9999px;
            line-height: 1.4;
        }

        .wa-header-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: var(--wa-text);
            background: var(--wa-bg-input);
            border: 1px solid var(--wa-border);
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .wa-header-link:hover {
            opacity: 0.85;
        }

        .wa-search-box {
            padding: 8px 12px 6px;
            border-bottom: 1px solid var(--wa-border);
        }

        .wa-search-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--wa-bg-header);
            border-radius: 8px;
            padding: 6px 10px;
        }

        .wa-search-input {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 13px;
            color: var(--wa-text);
        }

        .wa-search-input::placeholder {
            color: var(--wa-text-muted);
        }

        .wa-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            padding: 8px 0 4px;
        }

        .wa-chip {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            background: var(--wa-bg-chip);
            color: var(--wa-text-muted);
            transition: background 0.15s ease, color 0.15s ease;
        }

        .wa-chip:hover {
            color: var(--wa-text);
        }

        .wa-chip.active {
            background: var(--wa-accent);
            color: #ffffff;
        }

        .wa-chat-list {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
        }

        .wa-chat-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 14px;
            text-align: left;
            background: transparent;
            border: none;
            border-bottom: 1px solid var(--wa-border);
            cursor: pointer;
            color: inherit;
            transition: background 0.12s ease;
        }

        .wa-chat-item:hover {
            background: var(--wa-bg-hover);
        }

        .wa-chat-item.active {
            background: var(--wa-bg-active);
        }

        .wa-avatar {
            width: 42px;
            height: 42px;
            border-radius: 9999px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            color: #ffffff;
            letter-spacing: 0.02em;
        }

        .wa-avatar-sm {
            width: 38px;
            height: 38px;
            font-size: 13px;
        }

        .wa-chat-meta {
            flex: 1;
            min-width: 0;
        }

        .wa-chat-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }

        .wa-chat-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--wa-text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .wa-group-pill {
            font-size: 9.5px;
            font-weight: 700;
            padding: 1px 5px;
            border-radius: 4px;
            background: rgba(0, 168, 132, 0.14);
            color: var(--wa-accent);
            letter-spacing: 0.03em;
            flex-shrink: 0;
        }

        .wa-chat-time {
            font-size: 11px;
            color: var(--wa-text-muted);
            flex-shrink: 0;
        }

        .wa-chat-time.unread {
            color: var(--wa-accent);
            font-weight: 600;
        }

        .wa-chat-preview {
            font-size: 12.5px;
            color: var(--wa-text-muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-top: 2px;
        }

        .wa-chat-sub {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 4px;
            font-size: 11px;
            color: var(--wa-text-muted);
        }

        .wa-unread-badge {
            min-width: 19px;
            height: 19px;
            padding: 0 6px;
            border-radius: 9999px;
            background: var(--wa-accent);
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .wa-main {
            display: flex;
            flex-direction: column;
            min-height: 0;
            background: var(--wa-bg-chat);
        }

        .wa-main-header {
            padding: 10px 16px;
            background: var(--wa-bg-header);
            border-bottom: 1px solid var(--wa-border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .wa-header-info {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .wa-header-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .wa-select {
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid var(--wa-border);
            background: var(--wa-bg-input);
            color: var(--wa-text);
            font-size: 12.5px;
            outline: none;
            cursor: pointer;
        }

        .wa-messages {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 16px 6%;
            display: flex;
            flex-direction: column;
            gap: 6px;
            background-color: var(--wa-bg-chat);
            background-image: radial-gradient(var(--wa-bg-chat-dot) 1.25px, transparent 1.25px);
            background-size: 20px 20px;
        }

        .wa-day-divider {
            display: flex;
            justify-content: center;
            margin: 8px 0 6px;
        }

        .wa-day-pill {
            background: var(--wa-bg-pill);
            color: var(--wa-text-muted);
            font-size: 11px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 8px;
            box-shadow: 0 1px 0.5px rgba(11, 20, 26, 0.1);
        }

        .wa-msg-row {
            display: flex;
            flex-direction: column;
        }

        .wa-msg-row.out {
            align-items: flex-end;
        }

        .wa-msg-row.in {
            align-items: flex-start;
        }

        .wa-bubble {
            position: relative;
            max-width: min(68%, 540px);
            padding: 7px 9px 6px;
            border-radius: 9px;
            font-size: 13.5px;
            line-height: 1.45;
            color: var(--wa-text);
            box-shadow: var(--wa-shadow-bubble);
            word-break: break-word;
        }

        .wa-bubble.in {
            background: var(--wa-bg-in);
            border-top-left-radius: 2px;
        }

        .wa-bubble.out {
            background: var(--wa-bg-out);
            border-top-right-radius: 2px;
        }

        .wa-bubble.sticker {
            background: transparent;
            box-shadow: none;
            padding: 2px;
        }

        .wa-bubble.revoked {
            border: 1px dashed var(--wa-danger);
        }

        .wa-sender {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--wa-accent);
            margin-bottom: 2px;
        }

        .wa-quote {
            padding: 5px 8px;
            margin-bottom: 5px;
            border-left: 3px solid var(--wa-accent);
            border-radius: 6px;
            background: var(--wa-bg-quote);
            font-size: 12px;
        }

        .wa-quote-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--wa-accent);
            margin-bottom: 1px;
        }

        .wa-revoked-tag {
            font-size: 10.5px;
            font-weight: 700;
            color: var(--wa-danger);
            text-transform: uppercase;
            margin-bottom: 3px;
            letter-spacing: 0.02em;
        }

        .wa-media-img {
            display: block;
            max-width: 100%;
            max-height: 280px;
            border-radius: 7px;
            object-fit: cover;
            background: rgba(0, 0, 0, 0.06);
        }

        .wa-media-sticker {
            display: block;
            max-width: 148px;
            max-height: 148px;
            object-fit: contain;
        }

        .wa-media-video {
            display: block;
            max-width: 100%;
            max-height: 280px;
            border-radius: 7px;
        }

        .wa-media-audio {
            display: block;
            width: 240px;
            max-width: 100%;
            height: 36px;
        }

        .wa-doc-card {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 10px;
            border-radius: 7px;
            background: var(--wa-bg-quote);
            text-decoration: none;
            color: inherit;
            margin-bottom: 4px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .wa-msg-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 3px;
            font-size: 10.5px;
            color: var(--wa-text-muted);
        }

        .wa-msg-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: auto;
            opacity: 0.88;
            transition: opacity 0.15s ease;
        }

        .wa-bubble:hover .wa-msg-actions {
            opacity: 1;
        }

        .wa-action-btn {
            background: rgba(128, 128, 128, 0.12);
            border: none;
            border-radius: 5px;
            padding: 1px 6px;
            cursor: pointer;
            font-size: 10.5px;
            font-weight: 600;
            color: var(--wa-text-muted);
        }

        .wa-action-btn:hover {
            background: rgba(14, 116, 144, 0.16);
            color: var(--wa-text);
        }

        .wa-action-btn.danger:hover {
            color: var(--wa-danger);
        }

        .wa-reactions {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            margin-top: -5px;
            margin-bottom: 4px;
            padding: 0 6px;
            position: relative;
            z-index: 2;
        }

        .wa-reaction-pill {
            font-size: 12px;
            padding: 1px 6px;
            border-radius: 9999px;
            background: var(--wa-bg-in);
            border: 1px solid var(--wa-border);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
        }

        .wa-composer {
            padding: 10px 14px;
            background: var(--wa-bg-header);
            border-top: 1px solid var(--wa-border);
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .wa-reply-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 7px 10px;
            background: var(--wa-bg-input);
            border-left: 4px solid var(--wa-accent);
            border-radius: 8px;
            font-size: 12.5px;
        }

        .wa-composer-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .wa-icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 9999px;
            border: none;
            background: transparent;
            color: var(--wa-text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .wa-icon-btn:hover {
            background: var(--wa-bg-hover);
            color: var(--wa-text);
        }

        .wa-textarea {
            flex: 1;
            min-height: 42px;
            max-height: 120px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid var(--wa-border);
            background: var(--wa-bg-input);
            color: var(--wa-text);
            font-size: 13.5px;
            line-height: 1.4;
            resize: vertical;
            outline: none;
        }

        .wa-textarea:focus {
            border-color: var(--wa-accent);
        }

        .wa-send-btn {
            width: 42px;
            height: 42px;
            border-radius: 9999px;
            border: none;
            background: var(--wa-accent);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s ease, transform 0.1s ease;
        }

        .wa-send-btn:hover {
            background: var(--wa-accent-hover);
        }

        .wa-send-btn:active {
            transform: scale(0.95);
        }

        .wa-composer-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--wa-text-muted);
        }

        .wa-url-input {
            flex: 1;
            min-width: 180px;
            padding: 5px 10px;
            border-radius: 7px;
            border: 1px solid var(--wa-border);
            background: var(--wa-bg-input);
            color: var(--wa-text);
            font-size: 12px;
            outline: none;
        }

        .wa-empty {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px;
            text-align: center;
            color: var(--wa-text-muted);
            gap: 10px;
        }
    </style>

    @php
        $tz = config('wagateway.display_timezone', 'Asia/Jakarta');
        $conversationsList = $this->conversations;
        $totalUnread = (int) $conversationsList->sum('unread_count');
        $avatarColors = ['#00a884', '#0284c7', '#7c3aed', '#db2777', '#ea580c', '#0d9488', '#4f46e5', '#059669'];
        $makeInitials = function (?string $name, string $fallback): string {
            $source = trim((string) ($name ?: $fallback));
            $parts = preg_split('/\s+/', $source) ?: [];
            if (count($parts) >= 2) {
                return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
            }
            return mb_strtoupper(mb_substr($source, 0, 2));
        };
        $pickColor = function (string $key) use ($avatarColors): string {
            return $avatarColors[abs(crc32($key)) % count($avatarColors)];
        };
    @endphp

    <div class="wa-inbox" wire:poll.6s>
        <div class="wa-shell">
            {{-- Left Sidebar: Conversation List --}}
            <aside class="wa-sidebar">
                <div class="wa-sidebar-header">
                    <div class="wa-sidebar-title">
                        <span>Chats</span>
                        @if ($totalUnread > 0)
                            <span class="wa-badge-count">{{ $totalUnread }}</span>
                        @endif
                    </div>
                    <a href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}" class="wa-header-link">
                        Kelola CS
                    </a>
                </div>

                <div class="wa-search-box">
                    <div class="wa-search-wrap">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--wa-text-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            type="text"
                            class="wa-search-input"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama, grup, atau nomor..."
                        />
                    </div>

                    <div class="wa-filters">
                        @foreach ([
                            'all' => 'Semua',
                            'mine' => 'Saya',
                            'unassigned' => 'Belum ada CS',
                            'groups' => 'Grup',
                            'open' => 'Open',
                            'resolved' => 'Selesai',
                        ] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('filter', '{{ $key }}')"
                                class="wa-chip {{ $filter === $key ? 'active' : '' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="wa-chat-list">
                    @forelse ($conversationsList as $conv)
                        @php
                            $convName = $conv->contact_name ?: $conv->phone_number;
                            $convInitials = $makeInitials($conv->contact_name, $conv->phone_number);
                            $convBg = $pickColor($conv->phone_number);
                        @endphp
                        <button
                            type="button"
                            wire:key="conv-{{ $conv->id }}"
                            wire:click="selectConversation('{{ $conv->id }}')"
                            class="wa-chat-item {{ $selectedConversationId === $conv->id ? 'active' : '' }}"
                        >
                            <div class="wa-avatar" style="background: {{ $convBg }};">
                                {{ $convInitials }}
                            </div>

                            <div class="wa-chat-meta">
                                <div class="wa-chat-row">
                                    <span class="wa-chat-name">
                                        <span style="overflow: hidden; text-overflow: ellipsis;">{{ $convName }}</span>
                                        @if ($conv->is_group)
                                            <span class="wa-group-pill">GRUP</span>
                                        @endif
                                    </span>
                                    <span class="wa-chat-time {{ $conv->unread_count > 0 ? 'unread' : '' }}">
                                        {{ $conv->last_message_at?->copy()->timezone($tz)->isToday() ? $conv->last_message_at->copy()->timezone($tz)->format('H:i') : ($conv->last_message_at?->copy()->timezone($tz)->isYesterday() ? 'Kemarin' : $conv->last_message_at?->copy()->timezone($tz)->format('d/m/y') ?? '') }}
                                    </span>
                                </div>

                                <div class="wa-chat-preview">
                                    @if ($conv->last_message_direction === 'outbound')
                                        <span style="color: var(--wa-tick-muted); font-weight: 700;">&#10003;&#10003;</span>
                                    @endif
                                    {{ $conv->last_message_preview ?? 'Belum ada pesan' }}
                                </div>

                                <div class="wa-chat-sub">
                                    <span>{{ $conv->assignedUser?->name ?? 'Belum ada CS' }} &bull; {{ $conv->device?->name ?? '-' }}</span>
                                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                                        @if ($conv->unread_count > 0)
                                            <span class="wa-unread-badge">{{ $conv->unread_count }}</span>
                                        @endif
                                        <span>{{ ucfirst($conv->status) }}</span>
                                    </span>
                                </div>
                            </div>
                        </button>
                    @empty
                        <div style="padding: 36px 20px; text-align: center; font-size: 13px; color: var(--wa-text-muted);">
                            Belum ada percakapan pada filter ini.
                        </div>
                    @endforelse
                </div>
            </aside>

            {{-- Right Pane: Active Chat Thread --}}
            <section class="wa-main">
                @if ($this->selectedConversation)
                    @php
                        $active = $this->selectedConversation;
                        $activeName = $active->contact_name ?: $active->phone_number;
                        $activeInitials = $makeInitials($active->contact_name, $active->phone_number);
                        $activeBg = $pickColor($active->phone_number);
                        $threadMessages = \App\Models\Message::query()
                            ->with('user')
                            ->where('tenant_id', $active->tenant_id)
                            ->where('device_id', $active->device_id)
                            ->where(function ($q) use ($active): void {
                                $q->where('conversation_id', $active->id)
                                    ->orWhere('phone_number', $active->phone_number);
                            })
                            ->orderBy('created_at')
                            ->get();
                        $messagesByWaId = $threadMessages->whereNotNull('wa_message_id')->keyBy('wa_message_id');
                        $lastDateKey = null;
                    @endphp

                    <header class="wa-main-header">
                        <div class="wa-header-info">
                            <div class="wa-avatar wa-avatar-sm" style="background: {{ $activeBg }};">
                                {{ $activeInitials }}
                            </div>
                            <div style="min-width: 0;">
                                <div class="wa-chat-name" style="font-size: 15px;">
                                    <span>{{ $activeName }}</span>
                                    @if ($active->is_group)
                                        <span class="wa-group-pill">GRUP</span>
                                    @endif
                                </div>
                                <div style="font-size: 12px; color: var(--wa-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $active->phone_number }} &bull; {{ $active->device?->name ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="wa-header-controls">
                            <select class="wa-select" wire:change="assignAgent($event.target.value)">
                                <option value="">Belum Ditugaskan</option>
                                @foreach ($this->agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                        CS: {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>

                            <select class="wa-select" wire:change="changeStatus($event.target.value)">
                                <option value="open" @selected($active->status === 'open')>Open</option>
                                <option value="pending" @selected($active->status === 'pending')>Pending</option>
                                <option value="resolved" @selected($active->status === 'resolved')>Resolved</option>
                            </select>
                        </div>
                    </header>

                    <div
                        class="wa-messages"
                        wire:key="thread-{{ $active->id }}"
                        x-data="{
                            lastHeight: 0,
                            scrollBottom(force = false) {
                                const el = this.$el;
                                const nearBottom = (el.scrollHeight - el.scrollTop - el.clientHeight) < 180;
                                if (force || nearBottom) {
                                    el.scrollTop = el.scrollHeight;
                                }
                                this.lastHeight = el.scrollHeight;
                            },
                            init() {
                                this.$nextTick(() => this.scrollBottom(true));
                                setTimeout(() => this.scrollBottom(true), 180);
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
                        @forelse ($threadMessages as $msg)
                            @php
                                $msgLocalTime = $msg->created_at?->copy()->timezone($tz);
                                $dateKey = $msgLocalTime?->toDateString();
                                $showDay = $dateKey !== null && $dateKey !== $lastDateKey;
                                if ($showDay && $msgLocalTime) {
                                    $lastDateKey = $dateKey;
                                    $dayLabel = $msgLocalTime->isToday()
                                        ? 'Hari ini'
                                        : ($msgLocalTime->isYesterday() ? 'Kemarin' : $msgLocalTime->translatedFormat('d M Y'));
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
                                $quotedText = ! empty($meta['reply_text']) ? (string) $meta['reply_text'] : null;
                                $quotedSender = ! empty($meta['reply_sender']) ? (string) $meta['reply_sender'] : 'Balasan';
                                if ($quotedText === null && ! empty($meta['quoted_message_id']) && $messagesByWaId->has($meta['quoted_message_id'])) {
                                    $refMsg = $messagesByWaId->get($meta['quoted_message_id']);
                                    $quotedText = \Illuminate\Support\Str::limit((string) ($refMsg->body ?: "[{$refMsg->type}]"), 90);
                                    $quotedSender = $refMsg->direction === 'outbound' ? 'Anda' : ($refMsg->sender_name ?: $refMsg->phone_number);
                                }
                                $isVideo = $mediaUrl && ($msg->type === 'video' || str_starts_with(strtolower((string) $msg->media_mime), 'video/'));
                                $isAudio = $mediaUrl && ($msg->type === 'audio' || str_starts_with(strtolower((string) $msg->media_mime), 'audio/'));
                            @endphp

                            @if ($showDay && $dayLabel)
                                <div class="wa-day-divider">
                                    <span class="wa-day-pill">{{ $dayLabel }}</span>
                                </div>
                            @endif

                            <div class="wa-msg-row {{ $isOutbound ? 'out' : 'in' }}" wire:key="msg-{{ $msg->id }}">
                                <div class="wa-bubble {{ $isOutbound ? 'out' : 'in' }} {{ $isSticker ? 'sticker' : '' }} {{ $msg->is_revoked ? 'revoked' : '' }}">
                                    @if ($isOutbound && $msg->user)
                                        <div class="wa-sender">{{ $msg->user->name }}</div>
                                    @elseif (! $isOutbound && $active->is_group && $msg->sender_name)
                                        <div class="wa-sender" style="color: {{ $pickColor($msg->sender_name) }};">{{ $msg->sender_name }}</div>
                                    @endif

                                    @if ($msg->is_revoked)
                                        <div class="wa-revoked-tag">
                                            Dihapus pengirim {{ $msg->revoked_at ? '(' . $msg->revoked_at->format('H:i') . ')' : '' }}
                                        </div>
                                    @endif

                                    @if ($quotedText)
                                        <div class="wa-quote">
                                            <div class="wa-quote-label">{{ $quotedSender }}</div>
                                            <div>{{ $quotedText }}</div>
                                        </div>
                                    @endif

                                    @if ($isSticker)
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block;">
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="Sticker"
                                                loading="lazy"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';"
                                                class="wa-media-sticker"
                                            />
                                            <span style="display: none; font-size: 12px; font-style: italic; color: var(--wa-text-muted);">[Sticker tidak tersedia]</span>
                                        </a>
                                    @elseif ($mediaUrl && $msg->isImage())
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block; margin-bottom: {{ $msg->body ? '5px' : '0' }};">
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="{{ $msg->media_filename ?: 'Gambar' }}"
                                                loading="lazy"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';"
                                                class="wa-media-img"
                                            />
                                            <span style="display: none; font-size: 12px; font-style: italic; color: var(--wa-text-muted);">[Gambar tidak tersedia]</span>
                                        </a>
                                    @elseif ($isVideo)
                                        <video controls preload="metadata" class="wa-media-video" style="margin-bottom: {{ $msg->body ? '5px' : '0' }};">
                                            <source src="{{ $mediaUrl }}" type="{{ $msg->media_mime ?: 'video/mp4' }}">
                                        </video>
                                    @elseif ($isAudio)
                                        <audio controls preload="metadata" class="wa-media-audio">
                                            <source src="{{ $mediaUrl }}" type="{{ $msg->media_mime ?: 'audio/ogg' }}">
                                        </audio>
                                    @elseif ($mediaUrl)
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="wa-doc-card">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--wa-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $msg->media_filename ?: 'Dokumen' }}</span>
                                        </a>
                                    @elseif ($msg->type === 'sticker')
                                        <div style="font-size: 12.5px; font-style: italic; color: var(--wa-text-muted);">[Sticker]</div>
                                    @elseif ($msg->type === 'image')
                                        <div style="font-size: 12.5px; font-style: italic; color: var(--wa-text-muted);">[Gambar]</div>
                                    @elseif ($msg->type === 'location')
                                        <div style="font-size: 12.5px; font-weight: 600;">&#128205; {{ $msg->body ?: 'Lokasi dibagikan' }}</div>
                                    @elseif ($msg->type === 'contact')
                                        <div style="font-size: 12.5px; font-weight: 600;">&#128100; {{ $msg->body ?: 'Kontak dibagikan' }}</div>
                                    @endif

                                    @if ($msg->body && ! in_array($msg->type, ['location', 'contact'], true))
                                        <div style="white-space: pre-wrap;">{{ $msg->body }}</div>
                                    @endif

                                    <div class="wa-msg-footer">
                                        @if ($msg->wa_message_id && ! $msg->is_revoked)
                                            <div class="wa-msg-actions">
                                                <button type="button" wire:click="setReplyTo('{{ $msg->id }}')" class="wa-action-btn" title="Balas pesan">Balas</button>
                                                <button type="button" wire:click="startForward('{{ $msg->id }}')" class="wa-action-btn" title="Teruskan pesan">Teruskan</button>
                                                <button type="button" wire:click="reactToMessage('{{ $msg->id }}', '👍')" class="wa-action-btn" title="Reaksi Jempol">👍</button>
                                                <button type="button" wire:click="reactToMessage('{{ $msg->id }}', '❤️')" class="wa-action-btn" title="Reaksi Hati">❤️</button>
                                                @if ($isOutbound && $msg->type === 'text')
                                                    <button type="button" wire:click="startEdit('{{ $msg->id }}')" class="wa-action-btn" title="Edit pesan">Edit</button>
                                                @endif
                                                @if ($isOutbound)
                                                    <button type="button" wire:click="revokeMessage('{{ $msg->id }}')" class="wa-action-btn danger" title="Hapus untuk semua">Hapus</button>
                                                @endif
                                            </div>
                                        @endif

                                        @if (! empty($meta['edited']))
                                            <span style="font-style: italic;">diedit</span>
                                        @endif

                                        <span style="white-space: nowrap;">{{ $msgLocalTime?->format('H:i') }}</span>

                                        @if ($isOutbound)
                                            @if ($msg->status === 'read')
                                                <span title="Dibaca" style="color: var(--wa-tick-read); font-weight: 700; letter-spacing: -2px; padding-right: 2px;">&#10003;&#10003;</span>
                                            @elseif ($msg->status === 'delivered')
                                                <span title="Terkirim ke HP" style="color: var(--wa-tick-muted); font-weight: 700; letter-spacing: -2px; padding-right: 2px;">&#10003;&#10003;</span>
                                            @elseif ($msg->status === 'sent')
                                                <span title="Terkirim ke server WA" style="color: var(--wa-tick-muted); font-weight: 700;">&#10003;</span>
                                            @elseif ($msg->status === 'failed')
                                                <span title="{{ $msg->error_message ?: 'Gagal kirim' }}" style="color: var(--wa-danger); font-weight: 800;">!</span>
                                            @else
                                                <span title="{{ ucfirst($msg->status) }}" style="color: var(--wa-tick-muted);">&#9201;</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                @if ($reactionValues !== [])
                                    <div class="wa-reactions">
                                        @foreach (array_count_values($reactionValues) as $emoji => $count)
                                            <span class="wa-reaction-pill">{{ $emoji }}{{ $count > 1 ? ' ' . $count : '' }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="wa-empty">
                                <div style="font-size: 13.5px;">Belum ada riwayat pesan pada percakapan ini.</div>
                            </div>
                        @endforelse
                    </div>

                    @if ($forwardingMessageId)
                        <form wire:submit="submitForward" class="wa-composer">
                            <div class="wa-reply-banner" style="border-left-color: #3b82f6;">
                                <span><strong style="color: #2563eb;">Teruskan pesan</strong> — pilih percakapan atau ketik nomor/JID grup</span>
                                <button type="button" wire:click="cancelForward" class="wa-action-btn danger" style="font-size: 12px; font-weight: 700;">Batal</button>
                            </div>
                            <select class="wa-select" wire:change="$set('forwardTo', $event.target.value)">
                                <option value="">-- Pilih Cepat dari Daftar Percakapan --</option>
                                @foreach ($conversationsList as $fc)
                                    <option value="{{ $fc->phone_number }}">{{ $fc->contact_name ?: $fc->phone_number }} ({{ $fc->phone_number }})</option>
                                @endforeach
                            </select>
                            <div class="wa-composer-row">
                                <input
                                    type="text"
                                    wire:model="forwardTo"
                                    class="wa-url-input"
                                    placeholder="081234567890 atau 1203630xxxx@g.us"
                                    required
                                    style="padding: 10px 12px; font-size: 13px;"
                                />
                                <button type="submit" class="wa-send-btn" title="Teruskan sekarang">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    @elseif ($editingMessageId)
                        <form wire:submit="saveEdit" class="wa-composer">
                            <div class="wa-reply-banner" style="border-left-color: #f59e0b;">
                                <span><strong style="color: #d97706;">Mengedit pesan terkirim</strong></span>
                                <button type="button" wire:click="cancelEdit" class="wa-action-btn danger" style="font-size: 13px; font-weight: 700;">Batal</button>
                            </div>
                            <div class="wa-composer-row">
                                <textarea
                                    wire:model="editingText"
                                    rows="2"
                                    class="wa-textarea"
                                    placeholder="Tulis teks revisi..."
                                    required
                                ></textarea>
                                <button type="submit" class="wa-send-btn" title="Simpan edit">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    @else
                    <form wire:submit="sendReply" class="wa-composer">
                        @if ($specialPanel !== '')
                            <div style="padding: 10px; border-radius: 9px; background: var(--wa-bg-input); border: 1px solid var(--wa-border); display: flex; flex-direction: column; gap: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; font-weight: 700;">
                                    <span>
                                        @if ($specialPanel === 'location') Kirim Lokasi (GPS)
                                        @elseif ($specialPanel === 'contact') Kirim Kontak (vCard)
                                        @else Buat Polling
                                        @endif
                                    </span>
                                    <button type="button" wire:click="toggleSpecialPanel('{{ $specialPanel }}')" class="wa-action-btn danger" style="font-weight: 700;">Tutup</button>
                                </div>

                                @if ($specialPanel === 'location')
                                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px;">
                                        <input type="text" wire:model="locLat" class="wa-url-input" style="min-width: 0;" placeholder="Lat (-6.2088)" />
                                        <input type="text" wire:model="locLng" class="wa-url-input" style="min-width: 0;" placeholder="Lng (106.8456)" />
                                        <input type="text" wire:model="locName" class="wa-url-input" style="min-width: 0;" placeholder="Nama tempat" />
                                    </div>
                                @elseif ($specialPanel === 'contact')
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">
                                        <input type="text" wire:model="contactName" class="wa-url-input" style="min-width: 0;" placeholder="Nama kontak" />
                                        <input type="text" wire:model="contactPhone" class="wa-url-input" style="min-width: 0;" placeholder="0812xxxx" />
                                    </div>
                                @elseif ($specialPanel === 'poll')
                                    <input type="text" wire:model="pollQuestion" class="wa-url-input" placeholder="Pertanyaan polling..." />
                                    <input type="text" wire:model="pollOptions" class="wa-url-input" placeholder="Opsi dipisah ; (cth: Ya; Tidak; Mungkin)" />
                                @endif

                                <div style="display: flex; justify-content: flex-end;">
                                    <button type="button" wire:click="sendSpecialMessage" class="wa-chip active" style="padding: 5px 14px;">Kirim Sekarang</button>
                                </div>
                            </div>
                        @endif
                        @if ($replyToWaId)
                            <div class="wa-reply-banner">
                                <div style="min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <strong style="color: var(--wa-accent);">Membalas:</strong> {{ $replyToPreview }}
                                </div>
                                <button type="button" wire:click="cancelReply" class="wa-action-btn danger" style="font-size: 14px; font-weight: 700;">&times;</button>
                            </div>
                        @endif

                        <div class="wa-composer-row">
                            <label class="wa-icon-btn" title="Lampirkan file">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                </svg>
                                <input
                                    type="file"
                                    wire:model="attachment"
                                    style="display: none;"
                                    accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip"
                                />
                            </label>

                            <textarea
                                wire:model="replyText"
                                rows="1"
                                class="wa-textarea"
                                placeholder="Ketik pesan..."
                            ></textarea>

                            <button type="submit" class="wa-send-btn" title="Kirim pesan">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"></path>
                                </svg>
                            </button>
                        </div>

                        <div class="wa-composer-meta">
                            <button type="button" wire:click="toggleSpecialPanel('location')" class="wa-chip {{ $specialPanel === 'location' ? 'active' : '' }}">Lokasi</button>
                            <button type="button" wire:click="toggleSpecialPanel('contact')" class="wa-chip {{ $specialPanel === 'contact' ? 'active' : '' }}">Kontak</button>
                            <button type="button" wire:click="toggleSpecialPanel('poll')" class="wa-chip {{ $specialPanel === 'poll' ? 'active' : '' }}">Poll</button>
                            @if ($attachment)
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 9999px; background: var(--wa-bg-input); border: 1px solid var(--wa-border);">
                                    <span>{{ method_exists($attachment, 'getClientOriginalName') ? $attachment->getClientOriginalName() : 'File terpilih' }}</span>
                                    <button type="button" wire:click="$set('attachment', null)" class="wa-action-btn danger" style="font-weight: 700;">&times;</button>
                                </span>
                            @endif
                            <input
                                type="url"
                                wire:model="replyMediaUrl"
                                class="wa-url-input"
                                placeholder="Atau tempel URL gambar / dokumen opsional..."
                            />
                            @error('attachment')
                                <span style="color: var(--wa-danger); font-weight: 600;">{{ $message }}</span>
                            @enderror
                        </div>
                    </form>
                    @endif
                @else
                    <div class="wa-empty">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="var(--wa-accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.7;">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <div style="font-size: 16px; font-weight: 700; color: var(--wa-text);">Shared Inbox</div>
                        <div style="font-size: 13px; max-width: 320px;">
                            Pilih percakapan di sebelah kiri untuk membaca riwayat pesan, melihat gambar/dokumen, dan membalas pelanggan.
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>
