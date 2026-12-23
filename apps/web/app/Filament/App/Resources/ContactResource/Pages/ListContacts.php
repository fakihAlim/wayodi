<?php

namespace App\Filament\App\Resources\ContactResource\Pages;

use App\Filament\App\Resources\ContactResource;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Device;
use App\Models\Tenant;
use App\Services\ContactCsvImportService;
use App\Services\PhonebookSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncPhonebook')
                ->label('Sync Phonebook WA')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->schema([
                    Select::make('device_id')
                        ->label('Pilih Perangkat WhatsApp')
                        ->options(function (): array {
                            /** @var Tenant|null $tenant */
                            $tenant = Filament::getTenant();
                            if (! $tenant) {
                                return [];
                            }

                            return Device::query()
                                ->where('tenant_id', $tenant->id)
                                ->where('status', 'connected')
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->default(function (): ?string {
                            /** @var Tenant|null $tenant */
                            $tenant = Filament::getTenant();
                            if (! $tenant) {
                                return null;
                            }

                            return Device::query()
                                ->where('tenant_id', $tenant->id)
                                ->where('status', 'connected')
                                ->value('id');
                        })
                        ->required()
                        ->helperText('Pastikan perangkat sedang terhubung agar buku kontak WhatsApp dapat dibaca.'),

                    Toggle::make('saved_only')
                        ->label('Hanya kontak tersimpan di phonebook (abaikan PushName)')
                        ->helperText('Matikan opsi ini jika ingin ikut mengimpor nomor chat yang hanya memiliki nama profil WhatsApp (PushName).')
                        ->default(true),
                ])
                ->action(function (array $data, PhonebookSyncService $syncService): void {
                    /** @var Tenant|null $tenant */
                    $tenant = Filament::getTenant();
                    if (! $tenant) {
                        return;
                    }

                    $device = Device::query()
                        ->with(['tenant', 'waNode'])
                        ->where('tenant_id', $tenant->id)
                        ->find($data['device_id'] ?? null);

                    if (! $device) {
                        Notification::make()
                            ->title('Perangkat tidak ditemukan')
                            ->danger()
                            ->send();
                        return;
                    }

                    try {
                        $summary = $syncService->syncFromDevice($device, (bool) ($data['saved_only'] ?? true));
                        $body = "Total dibaca: {$summary['total']} | Baru: {$summary['imported']} | Diperbarui: {$summary['updated']} | Percakapan disinkronkan: {$summary['conversations_updated']}";
                        if ($summary['skipped_quota'] > 0) {
                            $body .= " | Dilewati (kuota penuh): {$summary['skipped_quota']}";
                        }

                        Notification::make()
                            ->title('Sinkronisasi Phonebook Selesai')
                            ->body($body)
                            ->color($summary['skipped_quota'] > 0 ? 'warning' : 'success')
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal menyinkronkan phonebook')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->schema([
                    FileUpload::make('csv_file')
                        ->label('Berkas CSV (Kolom: name, phone_number, notes)')
                        ->disk('local')
                        ->directory('tmp-imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->required(),

                    Select::make('group_ids')
                        ->label('Masukkan ke Grup Kontak (Opsional)')
                        ->options(fn (): array => ContactGroup::query()
                            ->where('tenant_id', Filament::getTenant()?->getKey())
                            ->pluck('name', 'id')
                            ->all())
                        ->multiple(),
                ])
                ->action(function (array $data, ContactCsvImportService $importer): void {
                    /** @var Tenant|null $tenant */
                    $tenant = Filament::getTenant();
                    if (! $tenant) {
                        return;
                    }

                    $relPath = (string) $data['csv_file'];
                    $fullPath = Storage::disk('local')->path($relPath);

                    try {
                        $summary = $importer->importFromFile(
                            tenant: $tenant,
                            filePath: $fullPath,
                            groupIds: array_map('intval', $data['group_ids'] ?? []),
                        );

                        Notification::make()
                            ->title('Import CSV Selesai')
                            ->body("Baru: {$summary['imported']}, Diperbarui: {$summary['updated']}, Dilewati: {$summary['skipped']}")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Import terhenti')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($relPath);
                    }
                }),

            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): StreamedResponse {
                    /** @var Tenant|null $tenant */
                    $tenant = Filament::getTenant();

                    return response()->streamDownload(function () use ($tenant): void {
                        $out = fopen('php://output', 'wb');
                        if (! $out) {
                            return;
                        }
                        fputcsv($out, ['name', 'phone_number', 'is_wa_registered', 'notes']);

                        if ($tenant) {
                            Contact::query()
                                ->where('tenant_id', $tenant->id)
                                ->orderBy('name')
                                ->chunk(500, function ($rows) use ($out): void {
                                    foreach ($rows as $row) {
                                        fputcsv($out, [
                                            $row->name,
                                            $row->phone_number,
                                            $row->is_wa_registered === null ? '' : ($row->is_wa_registered ? '1' : '0'),
                                            $row->notes,
                                        ]);
                                    }
                                });
                        }
                        fclose($out);
                    }, 'contacts-' . now()->format('Ymd-His') . '.csv', [
                        'Content-Type' => 'text/csv; charset=UTF-8',
                    ]);
                }),

            CreateAction::make()->label('Tambah Kontak'),
        ];
    }
}
