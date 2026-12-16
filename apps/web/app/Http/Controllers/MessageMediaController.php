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

            $headers = [];
            if (! empty($message->media_mime)) {
                $headers['Content-Type'] = $message->media_mime;
            }

            return Storage::disk($disk)->response(
                $message->media_path,
                $message->media_filename ?: basename($message->media_path),
                $headers,
            );
        }

        if (! empty($message->media_url)) {
            return redirect()->away($message->media_url);
        }

        abort(404);
    }
}
