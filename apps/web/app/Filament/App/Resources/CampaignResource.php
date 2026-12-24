<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\CampaignResource\Pages;
use App\Models\Campaign;
use App\Models\ContactGroup;
use App\Models\Device;
use App\Services\CampaignDispatcher;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Campaign Terjadwal';

    protected static ?string $modelLabel = 'Campaign';

    protected static ?string $pluralModelLabel = 'Campaign Terjadwal';

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konfigurasi Campaign')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Campaign')
                        ->required()
                        ->maxLength(150)
                        ->placeholder('Promo Akhir Tahun 2026'),

                    Select::make('device_id')
                        ->label('Perangkat Pengirim')
                        ->options(function (): array {
                            $tenant = Filament::getTenant();
                            if (! $tenant) {
                                return [];
                            }

                            return Device::query()
                                ->where('tenant_id', $tenant->id)
                                ->get()
                                ->mapWithKeys(fn (Device $d): array => [
                                    $d->id => "{$d->name} (" . ($d->phone_number ?: $d->status) . ')',
                                ])
                                ->all();
                        })
                        ->required()
                        ->searchable(),

                    Select::make('type')
                        ->label('Tipe Pesan')
                        ->options([
                            'text' => 'Teks',
                            'image' => 'Gambar (URL)',
                            'document' => 'Dokumen (URL)',
                        ])
                        ->default('text')
                        ->required()
                        ->live(),

                    DateTimePicker::make('scheduled_at')
                        ->label('Jadwal Pengiriman (Opsional)')
                        ->helperText('Isi tanggal & jam untuk mengirim otomatis sesuai jadwal. Kosongkan untuk menyimpan sebagai Draft.')
                        ->seconds(false),

                    TextInput::make('delay_seconds')
                        ->label('Jeda Antar Pesan (detik)')
                        ->numeric()
                        ->default(5)
                        ->minValue(1)
                        ->maxValue(300)
                        ->required(),

                    TextInput::make('jitter_max_sec')
                        ->label('Jitter Acak Maks (detik)')
                        ->numeric()
                        ->default(3)
                        ->minValue(0)
                        ->maxValue(60)
                        ->helperText('Menambahkan variasi jeda acak agar pola kirim lebih alami.'),

                    TextInput::make('send_window_start')
                        ->label('Jam Mulai Kirim (HH:MM)')
                        ->placeholder('08:00')
                        ->maxLength(5),

                    TextInput::make('send_window_end')
                        ->label('Jam Selesai Kirim (HH:MM)')
                        ->placeholder('20:00')
                        ->maxLength(5),

                    Toggle::make('simulate_typing')
                        ->label('Simulasi sedang mengetik (anti-ban)')
                        ->default(true),
                ])
                ->columns(2),

            Section::make('Konten Pesan & Spintax')
                ->schema([
                    Textarea::make('message_template')
                        ->label('Template Pesan')
                        ->rows(5)
                        ->required()
                        ->helperText('Mendukung variabel {nama}, {phone}, dan spintax acak seperti {Halo|Hai|Selamat pagi} {nama}.')
                        ->placeholder('{Halo|Hai} {nama}, ada promo spesial untuk Anda hari ini!'),

                    TextInput::make('media_url')
                        ->label('URL Media (jika tipe Gambar/Dokumen)')
                        ->url()
                        ->visible(fn ($get): bool => in_array($get('type'), ['image', 'document'], true)),

                    TextInput::make('media_filename')
                        ->label('Nama File (opsional)')
                        ->visible(fn ($get): bool => $get('type') === 'document'),
                ]),

            Section::make('Target Penerima')
                ->visibleOn('create')
                ->schema([
                    Select::make('contact_group_ids')
                        ->label('Pilih Grup Kontak')
                        ->multiple()
                        ->dehydrated(false)
                        ->options(function (): array {
                            $tenant = Filament::getTenant();
                            if (! $tenant) {
                                return [];
                            }

                            return ContactGroup::query()
                                ->where('tenant_id', $tenant->id)
                                ->pluck('name', 'id')
                                ->all();
                        }),

                    Textarea::make('raw_recipients')
                        ->label('Daftar Nomor Tambahan (opsional)')
                        ->rows(4)
                        ->dehydrated(false)
                        ->helperText('Satu penerima per baris. Format: "Nama|08123456789" atau "08123456789".')
                        ->placeholder("Budi|081234567890\nSiti|6285712345678"),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Campaign')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Campaign $record): string => $record->device?->name ?? '-'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'processing' => 'info',
                        'scheduled' => 'warning',
                        'failed', 'canceled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('scheduled_at')
                    ->label('Jadwal')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Manual / Draft'),

                TextColumn::make('total_recipients')
                    ->label('Progres')
                    ->formatStateUsing(function (Campaign $record): string {
                        $pct = $record->total_recipients > 0
                            ? min(100, (int) round((($record->sent_count + $record->failed_count) / $record->total_recipients) * 100))
                            : 0;

                        return "{$pct}% ({$record->sent_count}/{$record->total_recipients}" . ($record->failed_count > 0 ? ", {$record->failed_count} gagal" : '') . ')';
                    }),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'scheduled' => 'Terjadwal',
                        'processing' => 'Berjalan',
                        'completed' => 'Selesai',
                        'canceled' => 'Dibatalkan',
                        'failed' => 'Gagal',
                    ]),
            ])
            ->actions([
                Action::make('run_now')
                    ->label('Jalankan')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (Campaign $record): bool => in_array($record->status, ['draft', 'scheduled', 'paused'], true))
                    ->requiresConfirmation()
                    ->action(function (Campaign $record, CampaignDispatcher $dispatcher): void {
                        $dispatcher->dispatchCampaign($record);
                        Notification::make()
                            ->title('Campaign mulai diproses')
                            ->success()
                            ->send();
                    }),

                Action::make('pause')
                    ->label('Jeda')
                    ->icon('heroicon-o-pause')
                    ->color('warning')
                    ->visible(fn (Campaign $record): bool => $record->status === 'processing')
                    ->action(function (Campaign $record): void {
                        $record->update(['status' => 'paused']);
                        Notification::make()->title('Campaign dijeda')->warning()->send();
                    }),

                Action::make('sync_progress')
                    ->label('Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->visible(fn (Campaign $record): bool => $record->status === 'processing')
                    ->action(function (Campaign $record, CampaignDispatcher $dispatcher): void {
                        $dispatcher->syncProgress($record);
                        Notification::make()->title('Progres campaign diperbarui')->info()->send();
                    }),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Campaign $record): bool => in_array($record->status, ['draft', 'scheduled'], true))
                    ->requiresConfirmation()
                    ->action(function (Campaign $record): void {
                        $record->update(['status' => 'canceled']);
                        Notification::make()->title('Campaign dibatalkan')->warning()->send();
                    }),

                EditAction::make()
                    ->visible(fn (Campaign $record): bool => in_array($record->status, ['draft', 'scheduled'], true)),

                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaigns::route('/'),
            'create' => Pages\CreateCampaign::route('/create'),
            'edit' => Pages\EditCampaign::route('/{record}/edit'),
        ];
    }
}
