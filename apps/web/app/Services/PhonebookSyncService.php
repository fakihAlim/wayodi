<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\Tenant;
use InvalidArgumentException;
use Throwable;

class PhonebookSyncService
{
    public function __construct(
        protected WaEngineClient $engine,
        protected QuotaGuardService $quotaGuard,
    ) {
    }

    /**
     * Pull contacts from the device's whatsmeow store and upsert into Laravel contacts & conversations.
     *
     * @return array{imported: int, updated: int, skipped: int, skipped_quota: int, conversations_updated: int, total: int}
     */
    public function syncFromDevice(Device $device, bool $savedOnly = true): array
    {
        $tenant = $device->tenant;
        if (! $tenant) {
            throw new InvalidArgumentException('Workspace perangkat tidak ditemukan.');
        }

        $items = $this->engine->listContacts($device, $savedOnly);

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $skippedQuota = 0;
        $conversationsUpdated = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                $skipped++;
                continue;
            }

            $phone = PhoneNormalizer::normalize((string) ($item['phone'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));
            $isSaved = (bool) ($item['is_saved'] ?? false);

            if ($phone === null || $name === '') {
                $skipped++;
                continue;
            }

            /** @var Contact|null $contact */
            $contact = Contact::query()
                ->where('tenant_id', $tenant->id)
                ->where('phone_number', $phone)
                ->first();

            if ($contact) {
                $oldName = (string) $contact->name;
                $shouldRename = $isSaved || $oldName === '' || $oldName === $phone;
                $contact->fill([
                    'name' => $shouldRename ? $name : $oldName,
                    'is_wa_registered' => true,
                    'wa_verified_at' => now(),
                ]);
                if ($shouldRename && $oldName !== $name) {
                    $updated++;
                }
                $contact->save();
            } else {
                try {
                    $this->quotaGuard->ensureCanCreateContact($tenant, 1);
                } catch (QuotaExceededException) {
                    $skippedQuota++;
                    continue;
                }

                $contact = Contact::query()->create([
                    'tenant_id' => $tenant->id,
                    'phone_number' => $phone,
                    'name' => $name,
                    'is_wa_registered' => true,
                    'wa_verified_at' => now(),
                ]);
                $imported++;
            }

            $conversationsUpdated += $this->syncConversationNames($tenant->id, $phone, $contact->id, $contact->name, $isSaved);
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'skipped_quota' => $skippedQuota,
            'conversations_updated' => $conversationsUpdated,
            'total' => count($items),
        ];
    }

    /**
     * Save or update a contact in Laravel DB, sync matching conversations, and push best-effort to wa-engine.
     *
     * @return array{contact: Contact, conversation: ?Conversation, engine_synced: bool, engine_error: ?string}
     */
    public function addOrUpdateContact(
        Tenant $tenant,
        ?Device $device,
        string $name,
        string $phone,
        ?string $notes = null,
        bool $ensureConversation = false,
    ): array {
        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw new InvalidArgumentException('Nama kontak wajib diisi.');
        }

        $normalized = PhoneNormalizer::normalize($phone);
        if ($normalized === null) {
            throw new InvalidArgumentException('Nomor WhatsApp tidak valid.');
        }

        /** @var Contact|null $existing */
        $existing = Contact::query()
            ->where('tenant_id', $tenant->id)
            ->where('phone_number', $normalized)
            ->first();

        if (! $existing) {
            $this->quotaGuard->ensureCanCreateContact($tenant, 1);
        }

        $contact = Contact::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'phone_number' => $normalized,
            ],
            [
                'name' => $trimmedName,
                'notes' => $notes !== null ? (trim($notes) ?: null) : $existing?->notes,
            ],
        );

        $conversation = null;
        if ($ensureConversation && $device) {
            $conversation = Conversation::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'device_id' => $device->id,
                    'phone_number' => $normalized,
                ],
                [
                    'is_group' => false,
                    'contact_id' => $contact->id,
                    'contact_name' => $trimmedName,
                    'status' => 'open',
                    'unread_count' => 0,
                ],
            );
        }

        $this->syncConversationNames($tenant->id, $normalized, $contact->id, $trimmedName, true);
        if ($conversation) {
            $conversation->refresh();
        }

        $push = $this->pushContactToEngine($contact, $device, false);

        return [
            'contact' => $contact,
            'conversation' => $conversation,
            'engine_synced' => $push['engine_synced'],
            'engine_error' => $push['engine_error'],
        ];
    }

    /**
     * Sync an already-persisted contact to matching conversations and best-effort to wa-engine.
     *
     * @return array{engine_synced: bool, engine_error: ?string}
     */
    public function pushContactToEngine(Contact $contact, ?Device $device = null, bool $updateConversations = true): array
    {
        if ($updateConversations) {
            $this->syncConversationNames(
                (int) $contact->tenant_id,
                (string) $contact->phone_number,
                (int) $contact->id,
                (string) $contact->name,
                true,
            );
        }

        $targetDevice = $device ?? Device::query()
            ->with('waNode')
            ->where('tenant_id', $contact->tenant_id)
            ->where('status', 'connected')
            ->first();

        if (! $targetDevice) {
            return ['engine_synced' => false, 'engine_error' => 'Tidak ada perangkat terhubung.'];
        }

        try {
            $this->engine->saveContact($targetDevice, $contact->phone_number, $contact->name);
            return ['engine_synced' => true, 'engine_error' => null];
        } catch (Throwable $e) {
            return ['engine_synced' => false, 'engine_error' => $e->getMessage()];
        }
    }

    protected function syncConversationNames(
        int $tenantId,
        string $phone,
        int $contactId,
        string $name,
        bool $forceOverwrite,
    ): int {
        $convs = Conversation::query()
            ->where('tenant_id', $tenantId)
            ->where('is_group', false)
            ->where('phone_number', $phone)
            ->get();

        $affected = 0;
        foreach ($convs as $conv) {
            $curr = trim((string) ($conv->contact_name ?? ''));
            $shouldUpdateName = $forceOverwrite || $curr === '' || $curr === $phone;
            $dirty = false;

            if ($conv->contact_id !== $contactId) {
                $conv->contact_id = $contactId;
                $dirty = true;
            }
            if ($shouldUpdateName && $curr !== $name) {
                $conv->contact_name = $name;
                $dirty = true;
            }
            if ($dirty) {
                $conv->save();
                $affected++;
            }
        }

        return $affected;
    }
}
