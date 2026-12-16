<x-filament-panels::page>
    <style>
        .wg-inbox-wrap {
            --wg-surface: #ffffff;
            --wg-surface-alt: #f8fafc;
            --wg-border: #e2e8f0;
            --wg-text: #0f172a;
            --wg-muted: #64748b;
            --wg-accent: #059669;
            --wg-accent-soft: #ecfdf5;
            --wg-accent-text: #065f46;
            --wg-bubble-in: #ffffff;
            --wg-bubble-out: #059669;
            --wg-thread-bg: #f1f5f9;
            color: var(--wg-text);
        }
        html.dark .wg-inbox-wrap {
            --wg-surface: #18181b;
            --wg-surface-alt: #27272a;
            --wg-border: rgba(255, 255, 255, 0.12);
            --wg-text: #f4f4f5;
            --wg-muted: #a1a1aa;
            --wg-accent: #10b981;
            --wg-accent-soft: rgba(16, 185, 129, 0.14);
            --wg-accent-text: #34d399;
            --wg-bubble-in: #27272a;
            --wg-bubble-out: #059669;
            --wg-thread-bg: #09090b;
        }
        .wg-inbox-toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 12px;
        }
        .wg-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid var(--wg-border);
            background: var(--wg-surface);
            color: var(--wg-text);
            text-decoration: none;
            cursor: pointer;
        }
        .wg-btn:hover { background: var(--wg-surface-alt); }
        .wg-btn-primary {
            background: var(--wg-accent);
            border-color: var(--wg-accent);
            color: #ffffff;
        }
        .wg-inbox-card {
            display: grid;
            grid-template-columns: 320px 1fr;
            height: 600px;
            background: var(--wg-surface);
            border: 1px solid var(--wg-border);
            border-radius: 12px;
            overflow: hidden;
        }
        .wg-inbox-left {
            border-right: 1px solid var(--wg-border);
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .wg-inbox-left-head {
            padding: 12px;
            border-bottom: 1px solid var(--wg-border);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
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
        .wg-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .wg-filter-btn {
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            border: none;
            background: var(--wg-surface-alt);
            color: var(--wg-muted);
            cursor: pointer;
        }
        .wg-filter-btn.active {
            background: var(--wg-accent);
            color: #ffffff;
            font-weight: 600;
        }
        .wg-conv-list {
            flex: 1;
            overflow-y: auto;
        }
        .wg-conv-item {
            width: 100%;
            text-align: left;
            padding: 12px 14px;
            border: none;
            border-bottom: 1px solid var(--wg-border);
            background: transparent;
            color: var(--wg-text);
            cursor: pointer;
            display: block;
        }
        .wg-conv-item:hover { background: var(--wg-surface-alt); }
        .wg-conv-item.active { background: var(--wg-accent-soft); }
        .wg-conv-top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }
        .wg-conv-name {
            font-weight: 600;
            font-size: 13px;
            color: var(--wg-text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .wg-conv-time { font-size: 11px; color: var(--wg-muted); flex-shrink: 0; }
        .wg-conv-sub { font-size: 11px; color: var(--wg-muted); margin-top: 2px; }
        .wg-conv-preview {
            font-size: 12px;
            color: var(--wg-muted);
            margin-top: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .wg-conv-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 6px;
            font-size: 11px;
            color: var(--wg-muted);
        }
        .wg-unread-badge {
            background: var(--wg-accent);
            color: #ffffff;
            border-radius: 99px;
            padding: 1px 7px;
            font-size: 10px;
            font-weight: 700;
        }
        .wg-inbox-right {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .wg-thread-head {
            padding: 14px 18px;
            border-bottom: 1px solid var(--wg-border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: var(--wg-surface);
        }
        .wg-select {
            padding: 6px 10px;
            border-radius: 7px;
            border: 1px solid var(--wg-border);
            background: var(--wg-surface);
            color: var(--wg-text);
            font-size: 12px;
            font-weight: 500;
        }
        .wg-thread-body {
            flex: 1;
            overflow-y: auto;
            padding: 18px;
            background: var(--wg-thread-bg);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .wg-msg-row { display: flex; }
        .wg-msg-row.out { justify-content: flex-end; }
        .wg-bubble {
            max-width: 72%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.45;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .wg-bubble.in {
            background: var(--wg-bubble-in);
            color: var(--wg-text);
            border: 1px solid var(--wg-border);
        }
        .wg-bubble.out {
            background: var(--wg-bubble-out);
            color: #ffffff;
        }
        .wg-bubble-meta {
            font-size: 10px;
            opacity: 0.78;
            margin-top: 4px;
            text-align: right;
        }
        .wg-thread-reply {
            padding: 12px 16px;
            border-top: 1px solid var(--wg-border);
            background: var(--wg-surface);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        @media (max-width: 900px) {
            .wg-inbox-card { grid-template-columns: 1fr; height: auto; }
            .wg-inbox-left { border-right: none; border-bottom: 1px solid var(--wg-border); max-height: 300px; }
            .wg-thread-body { min-height: 320px; max-height: 400px; }
        }
    </style>

    <div wire:poll.8s class="wg-inbox-wrap">
        <div class="wg-inbox-toolbar">
            <a href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}" class="wg-btn">
                Kelola CS Agents
            </a>
        </div>

        <div class="wg-inbox-card">
            {{-- Left Pane: Conversation List --}}
            <div class="wg-inbox-left">
                <div class="wg-inbox-left-head">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama atau nomor..."
                        class="wg-input"
                    />

                    <div class="wg-filters">
                        @foreach ([
                            'all' => 'Semua',
                            'mine' => 'Saya',
                            'unassigned' => 'Belum ada CS',
                            'open' => 'Open',
                            'resolved' => 'Selesai',
                        ] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('filter', '{{ $key }}')"
                                class="wg-filter-btn {{ $filter === $key ? 'active' : '' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="wg-conv-list">
                    @forelse ($this->conversations as $conv)
                        <button
                            type="button"
                            wire:click="selectConversation('{{ $conv->id }}')"
                            class="wg-conv-item {{ $selectedConversationId === $conv->id ? 'active' : '' }}"
                        >
                            <div class="wg-conv-top">
                                <span class="wg-conv-name">{{ $conv->contact_name ?: $conv->phone_number }}</span>
                                <span class="wg-conv-time">{{ $conv->last_message_at?->diffForHumans(short: true) ?? '' }}</span>
                            </div>
                            <div class="wg-conv-sub">{{ $conv->phone_number }} &bull; {{ $conv->device?->name ?? '-' }}</div>
                            <div class="wg-conv-preview">
                                {{ $conv->last_message_direction === 'outbound' ? 'Anda: ' : '' }}{{ $conv->last_message_preview ?? 'Belum ada pesan' }}
                            </div>
                            <div class="wg-conv-meta">
                                <span>CS: {{ $conv->assignedUser?->name ?? 'Belum ada' }}</span>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    @if ($conv->unread_count > 0)
                                        <span class="wg-unread-badge">{{ $conv->unread_count }}</span>
                                    @endif
                                    <span>{{ ucfirst($conv->status) }}</span>
                                </div>
                            </div>
                        </button>
                    @empty
                        <div style="padding: 24px; text-align: center; font-size: 13px; color: var(--wg-muted);">
                            Belum ada percakapan pada filter ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Right Pane: Active Chat Thread --}}
            <div class="wg-inbox-right">
                @if ($this->selectedConversation)
                    @php($active = $this->selectedConversation)
                    <div class="wg-thread-head">
                        <div>
                            <div style="font-size: 15px; font-weight: 700; color: var(--wg-text);">
                                {{ $active->contact_name ?: $active->phone_number }}
                            </div>
                            <div style="font-size: 12px; color: var(--wg-muted);">
                                {{ $active->phone_number }} &bull; Perangkat: {{ $active->device?->name ?? '-' }}
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <select wire:change="assignAgent($event.target.value)" class="wg-select">
                                <option value="">Belum Ditugaskan</option>
                                @foreach ($this->agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                        CS: {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>

                            <select wire:change="changeStatus($event.target.value)" class="wg-select">
                                <option value="open" @selected($active->status === 'open')>Open</option>
                                <option value="pending" @selected($active->status === 'pending')>Pending</option>
                                <option value="resolved" @selected($active->status === 'resolved')>Resolved</option>
                            </select>
                        </div>
                    </div>

                    <div class="wg-thread-body">
                        @forelse ($active->messages()->orderBy('created_at')->get() as $msg)
                            @php($isOutbound = $msg->direction === 'outbound')
                            @php($mediaUrl = $msg->getMediaPreviewUrl())
                            <div class="wg-msg-row {{ $isOutbound ? 'out' : '' }}">
                                <div class="wg-bubble {{ $isOutbound ? 'out' : 'in' }}">
                                    @if ($isOutbound && $msg->user)
                                        <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; opacity: 0.85; margin-bottom: 3px;">
                                            {{ $msg->user->name }}
                                        </div>
                                    @endif

                                    @if ($mediaUrl && $msg->isImage())
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block; margin-bottom: 6px;">
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="{{ $msg->media_filename ?: 'Gambar' }}"
                                                style="max-height: 240px; max-width: 100%; border-radius: 8px; object-fit: cover; display: block;"
                                            />
                                        </a>
                                    @elseif ($mediaUrl)
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block; margin-bottom: 6px; font-size: 12px; text-decoration: underline; color: inherit;">
                                            Lampiran: {{ $msg->media_filename ?: $mediaUrl }}
                                        </a>
                                    @endif

                                    @if ($msg->body)
                                        <div style="white-space: pre-wrap; word-break: break-word;">{{ $msg->body }}</div>
                                    @endif

                                    <div class="wg-bubble-meta">
                                        {{ $msg->created_at?->format('H:i') }}
                                        @if ($isOutbound)
                                            &bull; {{ ucfirst($msg->status) }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div style="text-align: center; font-size: 13px; color: var(--wg-muted); margin-top: 40px;">
                                Belum ada riwayat pesan.
                            </div>
                        @endforelse
                    </div>

                    <form wire:submit="sendReply" class="wg-thread-reply">
                        <div style="display: flex; gap: 8px;">
                            <textarea
                                wire:model="replyText"
                                rows="2"
                                placeholder="Tulis balasan WhatsApp..."
                                class="wg-input"
                                style="flex: 1; resize: vertical;"
                            ></textarea>
                            <button type="submit" class="wg-btn wg-btn-primary" style="align-self: flex-end; height: 40px;">
                                Kirim
                            </button>
                        </div>
                        <input
                            type="url"
                            wire:model="replyMediaUrl"
                            placeholder="URL gambar / dokumen opsional..."
                            class="wg-input"
                            style="font-size: 12px; padding: 6px 10px;"
                        />
                    </form>
                @else
                    <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px; text-align: center; color: var(--wg-muted); font-size: 13px;">
                        Pilih percakapan di sebelah kiri untuk melihat riwayat chat dan membalas pelanggan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
