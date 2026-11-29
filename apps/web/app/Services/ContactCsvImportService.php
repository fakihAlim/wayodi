<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Tenant;

class ContactCsvImportService
{
    public function __construct(
        protected QuotaGuardService $quotaGuard,
    ) {
    }

    /**
     * @param array<int, int> $groupIds
     * @return array{imported: int, updated: int, skipped: int}
     */
    public function importFromFile(Tenant $tenant, string $filePath, array $groupIds = []): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return ['imported' => 0, 'updated' => 0, 'skipped' => 0];
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $headerMap = null;

        try {
            while (($row = fgetcsv($handle, 4096, ',')) !== false) {
                if ($row === [null] || count($row) === 0) {
                    continue;
                }

                // Detect header row on first non-empty line
                if ($headerMap === null) {
                    $lower = array_map(fn ($v) => strtolower(trim((string) $v)), $row);
                    if (in_array('phone', $lower, true) || in_array('phone_number', $lower, true) || in_array('nomor', $lower, true) || in_array('no_hp', $lower, true)) {
                        $headerMap = [
                            'name' => $this->findColumnIndex($lower, ['name', 'nama', 'fullname']) ?? 0,
                            'phone' => $this->findColumnIndex($lower, ['phone_number', 'phone', 'nomor', 'no_hp', 'whatsapp', 'wa']) ?? 1,
                            'notes' => $this->findColumnIndex($lower, ['notes', 'catatan', 'keterangan']),
                        ];
                        continue;
                    }

                    // Headerless CSV: assume col 0 = name, col 1 = phone
                    $headerMap = ['name' => 0, 'phone' => 1, 'notes' => 2];
                }

                $rawName = trim((string) ($row[$headerMap['name']] ?? ''));
                $rawPhone = trim((string) ($row[$headerMap['phone']] ?? ''));
                $rawNotes = $headerMap['notes'] !== null ? trim((string) ($row[$headerMap['notes']] ?? '')) : null;

                $normalized = PhoneNormalizer::normalize($rawPhone);
                if ($normalized === null) {
                    $skipped++;
                    continue;
                }

                if ($rawName === '') {
                    $rawName = $normalized;
                }

                $existing = Contact::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('phone_number', $normalized)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'name' => $rawName,
                        'notes' => $rawNotes !== '' ? $rawNotes : $existing->notes,
                    ]);
                    if (! empty($groupIds)) {
                        $existing->groups()->syncWithoutDetaching($groupIds);
                    }
                    $updated++;
                } else {
                    $this->quotaGuard->ensureCanCreateContact($tenant, 1);
                    $created = Contact::query()->create([
                        'tenant_id' => $tenant->id,
                        'name' => $rawName,
                        'phone_number' => $normalized,
                        'notes' => $rawNotes !== '' ? $rawNotes : null,
                    ]);
                    if (! empty($groupIds)) {
                        $created->groups()->syncWithoutDetaching($groupIds);
                    }
                    $imported++;
                }
            }
        } finally {
            fclose($handle);
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, string> $candidates
     */
    protected function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $idx = array_search($candidate, $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        return null;
    }
}
