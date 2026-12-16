<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Message;
use Throwable;

class CampaignDispatcher
{
    public function __construct(
        protected MessageDispatcher $messageDispatcher,
        protected MessageTemplateRenderer $renderer,
    ) {
    }

    public function dispatchCampaign(Campaign $campaign): void
    {
        $campaign->refresh();

        if (! in_array($campaign->status, ['draft', 'scheduled', 'paused'], true)) {
            return;
        }

        $device = $campaign->device;
        if (! $device || $device->status !== 'connected') {
            $campaign->update([
                'status' => 'failed',
            ]);

            return;
        }

        $campaign->update([
            'status' => 'processing',
            'started_at' => $campaign->started_at ?? now(),
        ]);

        $delayStep = max(1, (int) $campaign->delay_seconds);
        $index = 0;

        $campaign->recipients()
            ->where('status', 'pending')
            ->orderBy('id')
            ->chunkById(100, function ($recipients) use ($campaign, $device, $delayStep, &$index): void {
                /** @var CampaignRecipient $recipient */
                foreach ($recipients as $recipient) {
                    $variables = array_merge([
                        'nama' => $recipient->recipient_name ?: 'Pelanggan',
                        'name' => $recipient->recipient_name ?: 'Pelanggan',
                        'phone' => $recipient->phone_number,
                    ], $recipient->variables ?? []);

                    $renderedText = $campaign->message_template !== null
                        ? $this->renderer->render($campaign->message_template, $variables)
                        : null;

                    try {
                        $message = $this->messageDispatcher->queueOutbound($device, [
                            'to' => $recipient->phone_number,
                            'type' => $campaign->type,
                            'text' => $renderedText,
                            'media_url' => $campaign->media_url,
                            'filename' => $campaign->media_filename,
                            'source' => 'campaign',
                            'campaign_id' => $campaign->id,
                            'options' => [
                                'delay_seconds' => min(3600, $index * $delayStep),
                                'typing' => $campaign->simulate_typing,
                            ],
                            'metadata' => [
                                'campaign_id' => $campaign->id,
                                'campaign_name' => $campaign->name,
                                'recipient_id' => $recipient->id,
                            ],
                        ]);

                        $recipient->update([
                            'message_id' => $message->id,
                            'status' => 'queued',
                            'processed_at' => now(),
                        ]);

                        $index++;
                    } catch (Throwable $e) {
                        $recipient->update([
                            'status' => 'failed',
                            'error_message' => $e->getMessage(),
                            'processed_at' => now(),
                        ]);
                    }
                }
            });

        $this->syncProgress($campaign);
    }

    public function syncProgress(Campaign $campaign): void
    {
        $sentCount = Message::query()
            ->where('campaign_id', $campaign->id)
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->count();

        $failedMessagesCount = Message::query()
            ->where('campaign_id', $campaign->id)
            ->where('status', 'failed')
            ->count();

        $failedRecipientsCount = $campaign->recipients()
            ->where('status', 'failed')
            ->whereNull('message_id')
            ->count();

        $totalFailed = $failedMessagesCount + $failedRecipientsCount;

        $pendingRecipients = $campaign->recipients()
            ->where('status', 'pending')
            ->exists();

        $activeMessages = Message::query()
            ->where('campaign_id', $campaign->id)
            ->whereIn('status', ['queued', 'processing'])
            ->exists();

        $updates = [
            'sent_count' => $sentCount,
            'failed_count' => $totalFailed,
        ];

        if ($campaign->status === 'processing' && ! $pendingRecipients && ! $activeMessages) {
            $updates['status'] = 'completed';
            $updates['completed_at'] = now();
        }

        $campaign->update($updates);
    }
}
