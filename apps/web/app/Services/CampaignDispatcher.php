<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Models\Message;
use Carbon\Carbon;
use Throwable;

class CampaignDispatcher
{
    public function __construct(
        protected MessageDispatcher $messageDispatcher,
        protected MessageTemplateRenderer $renderer,
    ) {
    }

    public function isWithinSendWindow(Campaign $campaign, ?Carbon $now = null): bool
    {
        $start = trim((string) ($campaign->send_window_start ?? ''));
        $end = trim((string) ($campaign->send_window_end ?? ''));
        if ($start === '' || $end === '') {
            return true;
        }

        $tz = (string) config('wagateway.display_timezone', 'Asia/Jakarta');
        $local = ($now ?? now())->copy()->timezone($tz);
        $hhmm = $local->format('H:i');

        if ($start <= $end) {
            return $hhmm >= $start && $hhmm <= $end;
        }

        // Overnight window (e.g. 22:00 - 06:00)
        return $hhmm >= $start || $hhmm <= $end;
    }

    public function dispatchCampaign(Campaign $campaign): void
    {
        $campaign->refresh();

        if (! in_array($campaign->status, ['draft', 'scheduled', 'paused'], true)) {
            return;
        }

        if (! $this->isWithinSendWindow($campaign)) {
            if ($campaign->status !== 'scheduled') {
                $campaign->update(['status' => 'scheduled']);
            }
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
        $jitterMax = max(0, (int) ($campaign->jitter_max_sec ?? 0));
        $cumulativeDelay = 0;

        $campaign->recipients()
            ->where('status', 'pending')
            ->orderBy('id')
            ->chunkById(100, function ($recipients) use ($campaign, $device, $delayStep, $jitterMax, &$cumulativeDelay) {
                // Re-check status so Pause/Cancel takes effect between chunks.
                $freshStatus = Campaign::query()->whereKey($campaign->id)->value('status');
                if ($freshStatus !== 'processing') {
                    return false;
                }

                $phones = $recipients->pluck('phone_number')->filter()->unique()->values()->all();
                $optedOutPhones = Contact::query()
                    ->where('tenant_id', $campaign->tenant_id)
                    ->where('is_opted_out', true)
                    ->whereIn('phone_number', $phones)
                    ->pluck('phone_number')
                    ->flip();

                /** @var array<int, array<string, mixed>> $batchItems */
                $batchItems = [];
                /** @var array<int, CampaignRecipient> $batchRecipients */
                $batchRecipients = [];

                /** @var CampaignRecipient $recipient */
                foreach ($recipients as $recipient) {
                    if ($optedOutPhones->has($recipient->phone_number)) {
                        $recipient->update([
                            'status' => 'skipped',
                            'error_message' => 'Kontak telah opt-out (STOP / unsubscribe).',
                            'processed_at' => now(),
                        ]);
                        continue;
                    }

                    $variables = array_merge([
                        'nama' => $recipient->recipient_name ?: 'Pelanggan',
                        'name' => $recipient->recipient_name ?: 'Pelanggan',
                        'phone' => $recipient->phone_number,
                    ], $recipient->variables ?? []);

                    $renderedText = $campaign->message_template !== null
                        ? $this->renderer->render($campaign->message_template, $variables)
                        : null;

                    $jitter = $jitterMax > 0 ? random_int(0, $jitterMax) : 0;
                    $batchItems[] = [
                        'to' => $recipient->phone_number,
                        'type' => $campaign->type,
                        'text' => $renderedText,
                        'media_url' => $campaign->media_url,
                        'filename' => $campaign->media_filename,
                        'source' => 'campaign',
                        'campaign_id' => $campaign->id,
                        'options' => [
                            'delay_seconds' => min(86400, $cumulativeDelay),
                            'typing' => $campaign->simulate_typing,
                        ],
                        'metadata' => [
                            'campaign_id' => $campaign->id,
                            'campaign_name' => $campaign->name,
                            'recipient_id' => $recipient->id,
                        ],
                    ];
                    $batchRecipients[] = $recipient;
                    $cumulativeDelay += $delayStep + $jitter;
                }

                if ($batchItems === []) {
                    return;
                }

                try {
                    $this->messageDispatcher->queueOutboundBatch($device, $batchItems);
                    $now = now();
                    foreach ($batchRecipients as $recipient) {
                        $recipient->update([
                            'status' => 'queued',
                            'processed_at' => $now,
                        ]);
                    }
                } catch (Throwable $e) {
                    foreach ($batchRecipients as $recipient) {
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
