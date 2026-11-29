<?php

namespace App\Console\Commands;

use App\Models\WaNode;
use App\Services\WaEngineClient;
use Illuminate\Console\Command;
use Throwable;

class SyncWaNodesHealthCommand extends Command
{
    protected $signature = 'wagateway:sync-nodes';

    protected $description = 'Memperbarui status kesehatan, pemakaian RAM, dan sesi aktif dari seluruh WA Engine Node';

    public function handle(WaEngineClient $engine): int
    {
        foreach (WaNode::query()->get() as $node) {
            if ($node->status === 'maintenance') {
                continue;
            }

            try {
                $health = $engine->health($node);
                $node->update([
                    'status' => 'online',
                    'active_sessions_count' => (int) ($health['active_sessions'] ?? 0),
                    'memory_mb' => round((float) ($health['memory_alloc_mb'] ?? 0), 2),
                    'last_seen_at' => now(),
                ]);
            } catch (Throwable) {
                $node->update([
                    'status' => 'offline',
                ]);
            }
        }

        return self::SUCCESS;
    }
}
