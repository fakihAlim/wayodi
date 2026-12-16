<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Services\CampaignDispatcher;
use Illuminate\Console\Command;

class ProcessScheduledCampaignsCommand extends Command
{
    protected $signature = 'wagateway:process-campaigns';

    protected $description = 'Menjalankan campaign broadcast terjadwal yang sudah jatuh tempo dan menyinkronkan progres pengiriman';

    public function handle(CampaignDispatcher $dispatcher): int
    {
        $dueCampaigns = Campaign::query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->get();

        foreach ($dueCampaigns as $campaign) {
            $dispatcher->dispatchCampaign($campaign);
        }

        $activeCampaigns = Campaign::query()
            ->where('status', 'processing')
            ->get();

        foreach ($activeCampaigns as $campaign) {
            $dispatcher->syncProgress($campaign);
        }

        return self::SUCCESS;
    }
}
