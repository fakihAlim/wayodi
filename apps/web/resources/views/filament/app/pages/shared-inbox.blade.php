<x-filament-panels::page>
    <div wire:poll.8s class="space-y-4">
        <div class="flex items-center justify-end">
            <a
                href="{{ \App\Filament\App\Pages\TeamAgents::getUrl() }}"
                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-800 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
            >
                Kelola CS Agents
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12" style="min-height: 600px;">
            {{-- Left Pane: Conversation List --}}
            <div class="lg:col-span-4 flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="space-y-2.5 border-b border-gray-200 p-3 dark:border-white/10">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama atau nomor..."
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 placeholder-gray-400 focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100 dark:placeholder-gray-500"
                    />

                    <div class="flex flex-wrap gap-1 text-xs">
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
                                class="rounded-md px-2.5 py-1 font-medium transition {{ $filter === $key ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="flex-1 divide-y divide-gray-100 overflow-y-auto dark:divide-white/5" style="max-height: 530px;">
                    @forelse ($this->conversations as $conv)
                        <button
                            type="button"
                            wire:click="selectConversation('{{ $conv->id }}')"
                            class="w-full p-3.5 text-left transition hover:bg-gray-50 dark:hover:bg-white/5 {{ $selectedConversationId === $conv->id ? 'bg-primary-50 dark:bg-primary-950/30' : '' }}"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $conv->contact_name ?: $conv->phone_number }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $conv->phone_number }} &bull; {{ $conv->device?->name ?? '-' }}
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                        {{ $conv->last_message_at?->diffForHumans(short: true) ?? '' }}
                                    </span>
                                    @if ($conv->unread_count > 0)
                                        <span class="inline-flex items-center rounded-full bg-primary-600 px-2 py-0.5 text-[11px] font-bold text-white">
                                            {{ $conv->unread_count }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <p class="mt-1 truncate text-xs text-gray-600 dark:text-gray-300">
                                {{ $conv->last_message_direction === 'outbound' ? 'Anda: ' : '' }}{{ $conv->last_message_preview ?? 'Belum ada pesan' }}
                            </p>

                            <div class="mt-1.5 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                                <span>CS: {{ $conv->assignedUser?->name ?? 'Belum ada' }}</span>
                                <span class="font-medium {{ $conv->status === 'resolved' ? 'text-success-600 dark:text-success-400' : 'text-warning-600 dark:text-warning-400' }}">
                                    {{ ucfirst($conv->status) }}
                                </span>
                            </div>
                        </button>
                    @empty
                        <div class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                            Belum ada percakapan pada filter ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Right Pane: Active Chat Thread --}}
            <div class="lg:col-span-8 flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                @if ($this->selectedConversation)
                    @php($active = $this->selectedConversation)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-4 dark:border-white/10">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                                {{ $active->contact_name ?: $active->phone_number }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $active->phone_number }} &bull; Perangkat: {{ $active->device?->name ?? '-' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <select
                                wire:change="assignAgent($event.target.value)"
                                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-800 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100"
                            >
                                <option value="">Belum Ditugaskan</option>
                                @foreach ($this->agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                        CS: {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>

                            <select
                                wire:change="changeStatus($event.target.value)"
                                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-800 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100"
                            >
                                <option value="open" @selected($active->status === 'open')>Open</option>
                                <option value="pending" @selected($active->status === 'pending')>Pending</option>
                                <option value="resolved" @selected($active->status === 'resolved')>Resolved</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex-1 space-y-3 overflow-y-auto bg-gray-50 p-4 dark:bg-gray-950/50" style="max-height: 430px;">
                        @forelse ($active->messages()->orderBy('created_at')->get() as $msg)
                            @php($isOutbound = $msg->direction === 'outbound')
                            @php($mediaUrl = $msg->getMediaPreviewUrl())
                            <div class="flex {{ $isOutbound ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-lg rounded-xl px-3.5 py-2.5 text-sm shadow-sm {{ $isOutbound ? 'bg-primary-600 text-white' : 'border border-gray-200 bg-white text-gray-900 dark:border-white/10 dark:bg-gray-800 dark:text-gray-100' }}">
                                    @if ($isOutbound && $msg->user)
                                        <div class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide opacity-80">
                                            {{ $msg->user->name }}
                                        </div>
                                    @endif

                                    @if ($mediaUrl && $msg->isImage())
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="mb-1.5 block">
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="{{ $msg->media_filename ?: 'Gambar' }}"
                                                class="max-h-60 rounded-lg border border-black/10 object-cover dark:border-white/10"
                                            />
                                        </a>
                                    @elseif ($mediaUrl)
                                        <a
                                            href="{{ $mediaUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mb-1.5 block text-xs underline opacity-90"
                                        >
                                            Lampiran: {{ $msg->media_filename ?: $mediaUrl }}
                                        </a>
                                    @endif

                                    @if ($msg->body)
                                        <div class="whitespace-pre-wrap break-words">{{ $msg->body }}</div>
                                    @endif

                                    <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] opacity-75">
                                        <span>{{ $msg->created_at?->format('H:i') }}</span>
                                        @if ($isOutbound)
                                            <span>&bull; {{ ucfirst($msg->status) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-center text-sm text-gray-500 dark:text-gray-400">Belum ada riwayat pesan.</p>
                        @endforelse
                    </div>

                    <form wire:submit="sendReply" class="space-y-2 border-t border-gray-200 p-3 dark:border-white/10">
                        <div class="flex gap-2">
                            <textarea
                                wire:model="replyText"
                                rows="2"
                                placeholder="Tulis balasan WhatsApp..."
                                class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-gray-100 dark:placeholder-gray-500"
                            ></textarea>
                            <button
                                type="submit"
                                class="self-end rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500"
                            >
                                Kirim
                            </button>
                        </div>
                        <input
                            type="url"
                            wire:model="replyMediaUrl"
                            placeholder="URL gambar / dokumen opsional..."
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs text-gray-800 placeholder-gray-400 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:placeholder-gray-500"
                        />
                    </form>
                @else
                    <div class="flex flex-1 items-center justify-center p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        Pilih percakapan di sebelah kiri untuk melihat riwayat chat dan membalas pelanggan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
