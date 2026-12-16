<?php

namespace App\Filament\App\Resources\CampaignResource\Pages;

use App\Filament\App\Resources\CampaignResource;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Services\PhoneNormalizer;
use Filament\Resources\Pages\CreateRecord;

class CreateCampaign extends CreateRecord
{
    protected static string $resource = CampaignResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['status'] = ! empty($data['scheduled_at']) ? 'scheduled' : 'draft';

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Campaign $campaign */
        $campaign = $this->record;
        $rawState = $this->form->getRawState();

        $groupIds = (array) ($rawState['contact_group_ids'] ?? []);
        $rawRecipients = (string) ($rawState['raw_recipients'] ?? '');

        $unique = [];

        if (! empty($groupIds)) {
            $contacts = Contact::query()
                ->where('tenant_id', $campaign->tenant_id)
                ->whereHas('groups', fn ($q) => $q->whereIn('contact_groups.id', $groupIds))
                ->get();

            foreach ($contacts as $contact) {
                $phone = PhoneNormalizer::normalize($contact->phone_number);
                if ($phone !== null) {
                    $unique[$phone] = [
                        'contact_id' => $contact->id,
                        'phone_number' => $phone,
                        'recipient_name' => $contact->name,
                        'variables' => $contact->custom_attributes ?? [],
                    ];
                }
            }
        }

        $lines = preg_split('/[\r\n,;]+/', $rawRecipients) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = explode('|', $line, 2);
            if (count($parts) === 2) {
                $name = trim($parts[0]);
                $rawPhone = trim($parts[1]);
            } else {
                $name = 'Pelanggan';
                $rawPhone = $line;
            }

            $phone = PhoneNormalizer::normalize($rawPhone);
            if ($phone !== null && ! isset($unique[$phone])) {
                $unique[$phone] = [
                    'contact_id' => null,
                    'phone_number' => $phone,
                    'recipient_name' => $name !== '' ? $name : 'Pelanggan',
                    'variables' => [],
                ];
            }
        }

        foreach ($unique as $item) {
            CampaignRecipient::query()->create([
                'campaign_id' => $campaign->id,
                'contact_id' => $item['contact_id'],
                'phone_number' => $item['phone_number'],
                'recipient_name' => $item['recipient_name'],
                'variables' => $item['variables'],
                'status' => 'pending',
            ]);
        }

        $campaign->update([
            'total_recipients' => count($unique),
        ]);
    }
}
