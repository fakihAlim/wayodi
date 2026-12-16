@php
    /** @var \App\Models\Message $record */
    $record = $getRecord();
    $previewUrl = $record->getMediaPreviewUrl();
@endphp

@if ($previewUrl)
    <div class="space-y-2">
        @if ($record->isImage())
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                <img
                    src="{{ $previewUrl }}"
                    alt="{{ $record->media_filename ?: 'Gambar WhatsApp' }}"
                    class="max-h-72 rounded-lg border border-gray-200 object-contain shadow-sm dark:border-white/10"
                />
            </a>
        @endif

        <div class="flex items-center gap-3 text-xs">
            <span class="text-gray-600 dark:text-gray-300">
                {{ $record->media_filename ?: 'Lampiran Media' }}
                @if ($record->media_mime)
                    ({{ $record->media_mime }})
                @endif
            </span>
            <a
                href="{{ $previewUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="font-semibold text-primary-600 hover:underline dark:text-primary-400"
            >
                Buka / Unduh Media
            </a>
        </div>
    </div>
@else
    <span class="text-sm text-gray-500 dark:text-gray-400">—</span>
@endif
