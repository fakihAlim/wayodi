<x-filament-panels::page>
    <div wire:poll.8s class="grid grid-cols-1 gap-4 lg:grid-cols-12" style="min-height: 620px;">
        {{-- Left Pane: Conversation List --}}
        <div class="lg:col-span-4 flex flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 p-3 space-y-2 dark:border-white/10">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, nomor, atau pesan..."
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                />

                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach ([
                        'all' => 'Semua',
                        'mine' => 'Saya',
                        'unassigned' => 'Belum Ditugaskan',
                        'open' => 'Open',
                        'resolved' => 'Selesai',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('filter', '{{ $key }}')"
                            class="rounded-md px-2.5 py-1 font-medium transition {{ $filter === $key ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex-1 divide-y divide-gray-100 overflow-y-auto dark:divide-white/5" style="max-height: 540px;">
                @forelse ($this->conversations as $conv)
                    <button
                        type="button"
                        wire:click="selectConversation('{{ $conv->id }}')"
                        class="w-full text-left p-3 transition hover:bg-gray-50 dark:hover:bg-white/5 {{ $selectedConversationId === $conv->id ? 'bg-primary-50/70 dark:bg-primary-950/30' : '' }}"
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
                                <span class="text-[11px] text-gray-400">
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

                        <div class="mt-1.5 flex items-center justify-between text-[11px]">
                            <span class="rounded px-1.5 py-0.5 font-medium {{ $conv->status === 'resolved' ? 'bg-success-100 text-success-700 dark:bg-success-900/40 dark:text-success-300' : 'bg-warning-100 text-warning-700 dark:bg-warning-900/40 dark:text-warning-300' }}">
                                {{ strtoupper($conv->status) }}
                            </span>
                            <span class="text-gray-500 dark:text-gray-400">
                                CS: {{ $conv->assignedUser?->name ?? 'Belum ada' }}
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
        <div class="lg:col-span-8 flex flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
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
                            class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="">-- Belum Ditugaskan --</option>
                            @foreach ($this->agents as $agent)
                                <option value="{{ $agent->id }}" @selected($active->assigned_user_id === $agent->id)>
                                    CS: {{ $agent->name }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            wire:change="changeStatus($event.target.value)"
                            class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="open" @selected($active->status === 'open')>Open</option>
                            <option value="pending" @selected($active->status === 'pending')>Pending</option>
                            <option value="resolved" @selected($active->status === 'resolved')>Resolved</option>
                        </select>
                    </div>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto p-4 bg-gray-50/60 dark:bg-gray-950/40" style="max-height: 430px;">
                    @forelse ($active->messages()->orderBy('created_at')->get() as $msg)
                        @php($isOutbound = $msg->direction === 'outbound')
                        <div class="flex {{ $isOutbound ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-lg rounded-xl px-3.5 py-2.5 text-sm shadow-sm {{ $isOutbound ? 'bg-primary-600 text-white' : 'bg-white text-gray-900 border border-gray-200 dark:bg-gray-800 dark:text-white dark:border-white/10' }}">
                                @if ($isOutbound && $msg->user)
                                    <div class="mb-0.5 text-[10px] font-semibold uppercase tracking-wide opacity-80">
                                        {{ $msg->user->name }}
                                    </div>
                                @endif

                                @if ($msg->body)
                                    <div class="whitespace-pre-wrap break-words">{{ $msg->body }}</div>
                                @endif

                                @if ($msg->media_url)
                                    <div class="mt-1 text-xs underline opacity-90">
                                        Media: {{ $msg->media_filename ?: $msg->media_url }}
                                    </div>
                                @endif

                                <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] opacity-75">
                                    <span>{{ $msg->created_at?->format('H:i') }}</span>
                                    @if ($isOutbound)
                                        <span>&bull; {{ strtoupper($msg->status) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-sm text-gray-500">Belum ada riwayat pesan.</p>
                    @endforelse
                </div>

                <form wire:submit="sendReply" class="border-t border-gray-200 p-3 space-y-2 dark:border-white/10">
                    <div class="flex gap-2">
                        <textarea
                            wire:model="replyText"
                            rows="2"
                            placeholder="Tulis balasan WhatsApp ke pelanggan..."
                            class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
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
                        placeholder="URL Media opsional (gambar/dokumen)..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs text-gray-800 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                    />
                </form>
            @else
                <div class="flex flex-1 items-center justify-center p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Pilih percakapan di sebelah kiri untuk melihat riwayat chat dan membalas pelanggan.
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
