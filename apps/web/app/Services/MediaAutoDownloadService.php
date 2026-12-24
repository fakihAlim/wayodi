<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\Tenant;
use Throwable;

use function Illuminate\Support\defer;

class MediaAutoDownloadService
{
    /**
     * @return array<int, string>
     */
    public function getTargetsForDevice(Device $device): array
    {
        $contactPhones = Contact::query()
            ->where('tenant_id', $device->tenant_id)
            ->where('auto_download_media', true)
            ->pluck('phone_number')
            ->all();

        $convTargets = Conversation::query()
            ->where('device_id', $device->id)
            ->where('auto_download_media', true)
            ->pluck('phone_number')
            ->all();

        return array_values(array_unique(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            array_merge($contactPhones, $convTargets),
        ), static fn (string $v): bool => $v !== '')));
    }

    public function syncDevice(Device $device, bool $deferred = true): void
    {
        $deviceId = $device->id;

        $run = function () use ($deviceId): void {
            try {
                $fresh = Device::query()->with('waNode')->find($deviceId);
                if (! $fresh || ! $fresh->waNode) {
                    return;
                }

                $targets = $this->getTargetsForDevice($fresh);
                app(WaEngineClient::class)->syncAutoDownloadTargets($fresh, $targets, 5);
            } catch (Throwable) {
                // Keep UI snappy; rules will re-sync on next device connect.
            }
        };

        if ($deferred) {
            defer($run);
            return;
        }

        $run();
    }

    public function syncTenantDevices(Tenant $tenant, bool $deferred = true): void
    {
        $deviceIds = Device::query()
            ->where('tenant_id', $tenant->id)
            ->pluck('id')
            ->all();

        if ($deviceIds === []) {
            return;
        }

        $run = function () use ($deviceIds): void {
            $devices = Device::query()->with('waNode')->whereIn('id', $deviceIds)->get();
            $client = app(WaEngineClient::class);

            foreach ($devices as $device) {
                if (! $device->waNode) {
                    continue;
                }
                try {
                    $targets = $this->getTargetsForDevice($device);
                    $client->syncAutoDownloadTargets($device, $targets, 5);
                } catch (Throwable) {
                    // Best-effort sync; rules persist in database.
                }
            }
        };

        if ($deferred) {
            defer($run);
            return;
        }

        $run();
    }

    public function setForContact(Contact $contact, bool $enabled): void
    {
        $contact->update(['auto_download_media' => $enabled]);
        $this->syncContactConversationsAndDevices($contact);
    }

    public function syncContactConversationsAndDevices(Contact $contact): void
    {
        Conversation::query()
            ->where('tenant_id', $contact->tenant_id)
            ->where('phone_number', $contact->phone_number)
            ->update(['auto_download_media' => (bool) $contact->auto_download_media]);

        if ($contact->tenant) {
            $this->syncTenantDevices($contact->tenant, deferred: true);
        }
    }

    public function setForConversation(Conversation $conversation, bool $enabled): void
    {
        $conversation->update(['auto_download_media' => $enabled]);

        if (! $conversation->is_group) {
            $contact = $conversation->contact_id
                ? Contact::query()->where('tenant_id', $conversation->tenant_id)->find($conversation->contact_id)
                : Contact::query()
                    ->where('tenant_id', $conversation->tenant_id)
                    ->where('phone_number', $conversation->phone_number)
                    ->first();

            if ($contact) {
                $contact->update(['auto_download_media' => $enabled]);
                if ($contact->tenant) {
                    $this->syncTenantDevices($contact->tenant, deferred: true);
                    return;
                }
            }
        }

        if ($conversation->device) {
            $this->syncDevice($conversation->device, deferred: true);
        }
    }
}
