@php
    /** @var \App\Models\Message $record */
    $record = $getRecord();
    $previewUrl = $record->getMediaPreviewUrl();
@endphp

@if ($previewUrl)
    <div style="display: flex; flex-direction: column; gap: 8px;">
        @if ($record->isImage())
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block;">
                <img
                    src="{{ $previewUrl }}"
                    alt="{{ $record->media_filename ?: 'Gambar WhatsApp' }}"
                    style="max-height: 280px; max-width: 100%; border-radius: 8px; border: 1px solid rgba(128,128,128,0.25); object-fit: contain;"
                />
            </a>
        @endif

        <div style="display: flex; align-items: center; gap: 12px; font-size: 12px;">
            <span>
                {{ $record->media_filename ?: 'Lampiran Media' }}
                @if ($record->media_mime)
                    ({{ $record->media_mime }})
                @endif
            </span>
            <a
                href="{{ $previewUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                style="font-weight: 600; color: #059669; text-decoration: underline;"
            >
                Buka / Unduh Media
            </a>
        </div>
    </div>
@else
    <span style="font-size: 13px; opacity: 0.7;">—</span>
@endif
