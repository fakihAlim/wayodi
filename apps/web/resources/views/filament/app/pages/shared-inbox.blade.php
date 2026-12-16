<x-filament-panels::page>
    <div wire:poll.8s style="display: flex; flex-direction: column; gap: 1rem;">
        <div style="display: flex; justify-content: flex-end;">
            <a
                href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}"
                style="display: inline-flex; align-items: center; padding: 0.5rem 0.875rem; border-radius: 0.5rem; font-size: 0.8125rem; font-weight: 600; border: 1px solid rgba(128, 128, 128, 0.3); text-decoration: none; color: inherit;"
            >
                Kelola CS Agents
            </a>
        </div>

        <x-filament::section>
            <div style="display: grid; grid-template-columns: minmax(260px, 320px) 1fr; min-height: 580px; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.75rem; overflow: hidden;">
                {{-- Left Pane: Conversation List --}}
                <div style="border-right: 1px solid rgba(128, 128, 128, 0.22); display: flex; flex-direction: column; min-height: 0;">
                    <div style="padding: 0.75rem; border-bottom: 1px solid rgba(128, 128, 128, 0.22); display: flex; flex-direction: column; gap: 0.5rem;">
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Cari nama atau nomor..."
                            />
                        </x-filament::input.wrapper>

                        <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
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
                                    style="padding: 0.25rem 0.625rem; border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; border: 1px solid rgba(128, 128, 128, 0.22); cursor: pointer; {{ $filter === $key ? 'background: #059669; color: #ffffff; border-color: #059669;' : 'background: rgba(128, 128, 128, 0.1); color: inherit;' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div style="flex: 1; overflow-y: auto; max-height: 500px;">
                        @forelse ($this->conversations as $conv)
                            <button
                                type="button"
                                wire:click="selectConversation('{{ $conv->id }}')"
                                style="width: 100%; text-align: left; padding: 0.75rem 0.875rem; border: none; border-bottom: 1px solid rgba(128, 128, 128, 0.16); cursor: pointer; display: block; color: inherit; {{ $selectedConversationId === $conv->id ? 'background: rgba(16, 185, 129, 0.12);' : 'background: transparent;' }}"
                            >
                                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem;">
                                    <span style="font-weight: 600; font-size: 0.8125rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        {{ $conv->contact_name ?: $conv->phone_number }}
                                    </span>
                                    <span style="font-size: 0.6875rem; opacity: 0.65; flex-shrink: 0;">
                                        {{ $conv->last_message_at?->diffForHumans(short: true) ?? '' }}
                                    </span>
                                </div>
                                <div style="font-size: 0.6875rem; opacity: 0.7; margin-top: 2px;">
                                    {{ $conv->phone_number }} &bull; {{ $conv->device?->name ?? '-' }}
                                </div>
                                <div style="font-size: 0.75rem; opacity: 0.8; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $conv->last_message_direction === 'outbound' ? 'Anda: ' : '' }}{{ $conv->last_message_preview ?? 'Belum ada pesan' }}
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px; font-size: 0.6875rem; opacity: 0.75;">
                                    <span>CS: {{ $conv->assignedUser?->name ?? 'Belum ada' }}</span>
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        @if ($conv->unread_count > 0)
                                            <span style="background: #059669; color: #ffffff; border-radius: 9999px; padding: 1px 7px; font-size: 10px; font-weight: 700;">
                                                {{ $conv->unread_count }}
                                            </span>
                                        @endif
                                        <span>{{ ucfirst($conv->status) }}</span>
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div style="padding: 1.5rem; text-align: center; font-size: 0.8125rem; opacity: 0.7;">
                                Belum ada percakapan pada filter ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Right Pane: Active Chat Thread --}}
                <div style="display: flex; flex-direction: column; min-height: 0;">
                    @if ($this->selectedConversation)
                        @php($active = $this->selectedConversation)
                        <div style="padding: 0.875rem 1.125rem; border-bottom: 1px solid rgba(128, 128, 128, 0.22); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
                            <div>
                                <div style="font-size: 0.9375rem; font-weight: 700;">
                                    {{ $active->contact_name ?: $active->phone_number }}
                                </div>
                                <div style="font-size: 0.75rem; opacity: 0.7;">
                                    {{ $active->phone_number }} &bull; Perangkat: {{ $active->device?->name ?? '-' }}
                                </div>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:change="assignAgent($event.target.value)">
                                        <option value="">Belum Ditugaskan</option>
                                        @foreach ($this->agents as $agent)
                                            <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                                CS: {{ $agent->name }}
                                            </option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>

                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:change="changeStatus($event.target.value)">
                                        <option value="open" @selected($active->status === 'open')>Open</option>
                                        <option value="pending" @selected($active->status === 'pending')>Pending</option>
                                        <option value="resolved" @selected($active->status === 'resolved')>Resolved</option>
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>
                        </div>

                        <div style="flex: 1; overflow-y: auto; padding: 1.125rem; background: rgba(128, 128, 128, 0.06); display: flex; flex-direction: column; gap: 0.75rem; max-height: 410px;">
                            @forelse ($active->messages()->orderBy('created_at')->get() as $msg)
                                @php($isOutbound = $msg->direction === 'outbound')
                                @php($mediaUrl = $msg->getMediaPreviewUrl())
                                <div style="display: flex; {{ $isOutbound ? 'justify-content: flex-end;' : 'justify-content: flex-start;' }}">
                                    <div style="max-width: 72%; padding: 0.625rem 0.875rem; border-radius: 0.75rem; font-size: 0.8125rem; line-height: 1.45; {{ $isOutbound ? 'background: #059669; color: #ffffff;' : 'background: rgba(128, 128, 128, 0.14); color: inherit; border: 1px solid rgba(128, 128, 128, 0.22);' }}">
                                        @if ($isOutbound && $msg->user)
                                            <div style="font-size: 0.625rem; font-weight: 700; text-transform: uppercase; opacity: 0.85; margin-bottom: 3px;">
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
                                            <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" style="display: block; margin-bottom: 6px; font-size: 0.75rem; text-decoration: underline; color: inherit;">
                                                Lampiran: {{ $msg->media_filename ?: $mediaUrl }}
                                            </a>
                                        @endif

                                        @if ($msg->body)
                                            <div style="white-space: pre-wrap; word-break: break-word;">{{ $msg->body }}</div>
                                        @endif

                                        <div style="font-size: 0.625rem; opacity: 0.78; margin-top: 4px; text-align: right;">
                                            {{ $msg->created_at?->format('H:i') }}
                                            @if ($isOutbound)
                                                &bull; {{ ucfirst($msg->status) }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div style="text-align: center; font-size: 0.8125rem; opacity: 0.7; margin-top: 2.5rem;">
                                    Belum ada riwayat pesan.
                                </div>
                            @endforelse
                        </div>

                        <form wire:submit="sendReply" style="padding: 0.75rem 1rem; border-top: 1px solid rgba(128, 128, 128, 0.22); display: flex; flex-direction: column; gap: 0.5rem;">
                            <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                                <div style="flex: 1;">
                                    <x-filament::input.wrapper>
                                        <textarea
                                            wire:model="replyText"
                                            rows="2"
                                            placeholder="Tulis balasan WhatsApp..."
                                            style="width: 100%; padding: 0.5rem 0.75rem; background: transparent; border: none; color: inherit; font-size: 0.8125rem; resize: vertical; outline: none;"
                                        ></textarea>
                                    </x-filament::input.wrapper>
                                </div>
                                <x-filament::button type="submit">
                                    Kirim
                                </x-filament::button>
                            </div>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    type="url"
                                    wire:model="replyMediaUrl"
                                    placeholder="URL gambar / dokumen opsional..."
                                />
                            </x-filament::input.wrapper>
                        </form>
                    @else
                        <div style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem; text-align: center; opacity: 0.7; font-size: 0.8125rem;">
                            Pilih percakapan di sebelah kiri untuk melihat riwayat chat dan membalas pelanggan.
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
