<?php

namespace App\Console\Commands;

use App\Models\WaNode;
use App\Services\HealthAlertService;
use App\Services\WaEngineClient;
use Illuminate\Console\Command;
use Throwable;

class SyncWaNodesHealthCommand extends Command
{
    protected $signature = 'wagateway:sync-nodes';

    protected $description = 'Memperbarui status kesehatan, pemakaian RAM, sesi aktif dari seluruh WA Engine Node, serta memeriksa kesehatan worker';

    public function handle(WaEngineClient $engine, HealthAlertService $alertService): int
    {
        foreach (WaNode::query()->get() as $node) {
            if ($node->status === 'maintenance') {
                continue;
            }

            $wasOffline = $node->status === 'offline';

            try {
                $health = $engine->health($node);
                $node->update([
                    'status' => 'online',
                    'active_sessions_count' => (int) ($health['active_sessions'] ?? 0),
                    'memory_mb' => round((float) ($health['memory_alloc_mb'] ?? 0), 2),
                    'last_seen_at' => now(),
                ]);

                if ($wasOffline) {
                    $alertService->notifyNodeRecovered($node->fresh());
                }
            } catch (Throwable $e) {
                $node->update([
                    'status' => 'offline',
                ]);

                $alertService->notifyNodeOffline($node->fresh(), $e->getMessage());
            }
        }

        $alertService->checkDiskUsage();
        $alertService->checkWorkerHealth();
        $alertService->dispatchWorkerHeartbeat();

        return self::SUCCESS;
    }
}
