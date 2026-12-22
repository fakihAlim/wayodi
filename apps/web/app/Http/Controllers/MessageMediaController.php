<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageMediaController extends Controller
{
    public function show(Message $message): StreamedResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        $canAccess = $user->is_super_admin || ($message->tenant && $user->canAccessTenant($message->tenant));
        if (! $canAccess) {
            abort(403);
        }

        if (! empty($message->media_path)) {
            $disk = $message->media_disk ?: 'local';
            if (! Storage::disk($disk)->exists($message->media_path)) {
                abort(404, 'Berkas media tidak ditemukan atau sudah dihapus.');
            }

            $detectedMime = strtolower(trim(explode(';', (string) ($message->media_mime ?? ''))[0]));
            if ($detectedMime === '' || $detectedMime === 'application/octet-stream') {
                $probed = Storage::disk($disk)->mimeType($message->media_path);
                if (is_string($probed) && $probed !== '') {
                    $detectedMime = strtolower($probed);
                }
            }

            $headers = [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=86400',
            ];
            if ($detectedMime !== '') {
                $headers['Content-Type'] = $detectedMime;
            }

            $isInlineMedia = $message->isImage()
                || str_starts_with($detectedMime, 'image/')
                || str_starts_with($detectedMime, 'video/')
                || str_starts_with($detectedMime, 'audio/')
                || $detectedMime === 'application/pdf';

            $filename = $message->media_filename ?: basename($message->media_path);
            if ($isInlineMedia) {
                $headers['Content-Disposition'] = 'inline; filename="' . addslashes($filename) . '"';
            }

            return Storage::disk($disk)->response(
                $message->media_path,
                $filename,
                $headers,
                $isInlineMedia ? 'inline' : 'attachment',
            );
        }

        if (! empty($message->media_url)) {
            return redirect()->away($message->media_url);
        }

        abort(404);
    }
}
