<?php

namespace App\Console\Commands;

use App\Models\Message;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneExpiredMediaCommand extends Command
{
    protected $signature = 'wagateway:prune-media';

    protected $description = 'Menghapus berkas lampiran media lama dari SSD agar ruang penyimpanan CloudPanel tetap hemat';

    public function handle(): int
    {
        $days = (int) config('wagateway.media_retention_days', 0);
        if ($days <= 0) {
            $this->info('Retensi media diatur permanen (WA_MEDIA_RETENTION_DAYS=0); tidak ada berkas yang dihapus.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);

        $deletedCount = 0;

        Message::query()
            ->whereNotNull('media_path')
            ->where('is_revoked', false)
            ->where('created_at', '<', $cutoff)
            ->chunkById(200, function ($messages) use (&$deletedCount): void {
                foreach ($messages as $message) {
                    $disk = $message->media_disk ?: 'local';
                    if (Storage::disk($disk)->exists($message->media_path)) {
                        Storage::disk($disk)->delete($message->media_path);
                        $deletedCount++;
                    }

                    $message->update(['media_path' => null]);
                }
            });

        $this->info("Berhasil membersihkan {$deletedCount} berkas media yang berusia lebih dari {$days} hari.");

        return self::SUCCESS;
    }
}
