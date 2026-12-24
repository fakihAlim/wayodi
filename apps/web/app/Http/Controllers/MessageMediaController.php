<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Services\WaEngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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

            // Optional Nginx X-Accel-Redirect fast-path so PHP-FPM is freed immediately for large media files.
            if ($disk === 'local' && (bool) config('wagateway.use_x_accel_redirect', false)) {
                $prefix = rtrim((string) config('wagateway.x_accel_prefix', '/protected-media'), '/');
                $headers['X-Accel-Redirect'] = $prefix . '/' . ltrim($message->media_path, '/');

                return response()->stream(static function (): void {}, 200, $headers);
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

        // Stream large inbound media (>5 MB) directly from Go wa-engine disk storage.
        $nodeMediaId = is_array($message->metadata) ? ($message->metadata['media_node_id'] ?? null) : null;
        if (is_string($nodeMediaId) && $nodeMediaId !== '' && $message->device) {
            try {
                $resp = app(WaEngineClient::class)->fetchMediaStream($message->device, $nodeMediaId);
                if ($resp->successful()) {
                    $detectedMime = strtolower(trim(explode(';', (string) ($message->media_mime ?: $resp->header('Content-Type') ?: 'application/octet-stream'))[0]));
                    $filename = $message->media_filename ?: $nodeMediaId;
                    $isInline = $message->isImage()
                        || str_starts_with($detectedMime, 'image/')
                        || str_starts_with($detectedMime, 'video/')
                        || str_starts_with($detectedMime, 'audio/')
                        || $detectedMime === 'application/pdf';

                    $psrBody = $resp->toPsrResponse()->getBody();

                    return response()->stream(function () use ($psrBody): void {
                        while (! $psrBody->eof()) {
                            echo $psrBody->read(65536);
                        }
                    }, 200, [
                        'Content-Type' => $detectedMime,
                        'Content-Disposition' => ($isInline ? 'inline' : 'attachment') . '; filename="' . addslashes($filename) . '"',
                        'X-Content-Type-Options' => 'nosniff',
                        'Cache-Control' => 'private, max-age=86400',
                    ]);
                }
            } catch (Throwable) {
                abort(404, 'Gagal mengambil berkas media dari node WhatsApp.');
            }
        }

        abort(404);
    }
}
