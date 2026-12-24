<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\ContactResource\Pages;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Tenant;
use App\Services\MediaAutoDownloadService;
use App\Services\MessageDispatcher;
use App\Services\WaEngineClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Daftar Kontak';

    protected static ?string $modelLabel = 'Kontak';

    protected static ?string $pluralModelLabel = 'Daftar Kontak';

    protected static string | UnitEnum | null $navigationGroup = 'Buku Kontak';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Kontak WhatsApp')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('phone_number')
                        ->label('Nomor WhatsApp')
                        ->required()
                        ->maxLength(25)
                        ->placeholder('081234567890 (otomatis dinormalisasi ke 628xx)'),

                    Select::make('groups')
                        ->label('Grup / Label Kontak')
                        ->relationship(
                            name: 'groups',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn ($query) => $query->where('tenant_id', Filament::getTenant()?->getKey()),
                        )
                        ->multiple()
                        ->preload(),

                    Toggle::make('auto_download_media')
                        ->label('Otomatis download semua media')
                        ->helperText('Jika aktif, semua foto, video, audio, dan dokumen dari kontak ini (termasuk file besar & hasil sync riwayat) otomatis diunduh dan disimpan permanen.')
                        ->default(false),

                    Toggle::make('is_opted_out')
                        ->label('Opt-out / Blokir Broadcast')
                        ->helperText('Aktif otomatis jika kontak membalas STOP/UNSUB. Kontak dilewati saat broadcast dan campaign.')
                        ->default(false),

                    Textarea::make('notes')
                        ->label('Catatan')
                        ->maxLength(2000)
                        ->columnSpanFull(),

                    KeyValue::make('custom_attributes')
                        ->label('Atribut Tambahan (Opsional)')
                        ->keyLabel('Nama Variabel')
                        ->valueLabel('Nilai')
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('phone_number')
                    ->label('Nomor WA')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('groups.name')
                    ->label('Grup / Label')
                    ->badge(),

                IconColumn::make('is_wa_registered')
                    ->label('Terdaftar WA')
                    ->boolean()
                    ->placeholder('—'),

                IconColumn::make('auto_download_media')
                    ->label('Auto Media')
                    ->boolean()
                    ->tooltip('Otomatis unduh semua media dari kontak ini'),

                IconColumn::make('is_opted_out')
                    ->label('Opt-out')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('gray')
                    ->tooltip('Dilewati saat broadcast/campaign'),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('groups')
                    ->label('Filter Grup')
                    ->relationship('groups', 'name'),
            ])
            ->recordActions([
                Action::make('quickSend')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->schema([
                        Select::make('device_id')
                            ->label('Pilih Perangkat Pengirim')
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
                            ->required(),

                        Textarea::make('text')
                            ->label('Isi Pesan Teks')
                            ->rows(4)
                            ->required(),
                    ])
                    ->action(function (Contact $record, array $data, MessageDispatcher $dispatcher): void {
                        $device = Device::query()->find($data['device_id']);
                        if (! $device) {
                            Notification::make()->title('Perangkat tidak ditemukan')->danger()->send();
                            return;
                        }

                        try {
                            $dispatcher->queueOutbound($device, [
                                'to' => $record->phone_number,
                                'type' => 'text',
                                'text' => $data['text'],
                                'source' => 'dashboard',
                            ]);

                            Notification::make()
                                ->title('Pesan masuk ke antrean pengiriman')
                                ->body("Tujuan: {$record->name} ({$record->phone_number})")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal mengirim')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('verifyWa')
                    ->label('Cek WA')
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->action(function (Contact $record, WaEngineClient $engine): void {
                        /** @var Device|null $device */
                        $device = Device::query()
                            ->where('tenant_id', $record->tenant_id)
                            ->where('status', 'connected')
                            ->first();

                        if (! $device) {
                            Notification::make()
                                ->title('Tidak ada perangkat yang sedang terhubung')
                                ->warning()
                                ->send();
                            return;
                        }

                        try {
                            $res = $engine->checkNumbers($device, [$record->phone_number]);
                            $isReg = (bool) ($res[0]['is_registered'] ?? false);
                            $record->update([
                                'is_wa_registered' => $isReg,
                                'wa_verified_at' => now(),
                            ]);

                            Notification::make()
                                ->title($isReg ? 'Nomor aktif terdaftar di WhatsApp' : 'Nomor TIDAK terdaftar di WhatsApp')
                                ->color($isReg ? 'success' : 'danger')
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal mengecek nomor')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('toggleAutoMedia')
                    ->label(fn (Contact $record): string => $record->auto_download_media ? 'Stop Auto Media' : 'Auto Media')
                    ->icon(fn (Contact $record): string => $record->auto_download_media ? 'heroicon-o-arrow-down-circle' : 'heroicon-o-cloud-arrow-down')
                    ->color(fn (Contact $record): string => $record->auto_download_media ? 'warning' : 'gray')
                    ->action(function (Contact $record, MediaAutoDownloadService $autoDL): void {
                        $next = ! (bool) $record->auto_download_media;
                        $autoDL->setForContact($record, $next);

                        Notification::make()
                            ->title($next ? 'Auto-download semua media diaktifkan' : 'Auto-download semua media dimatikan')
                            ->body($record->name . ' (' . $record->phone_number . ')')
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContacts::route('/'),
            'create' => Pages\CreateContact::route('/create'),
            'edit' => Pages\EditContact::route('/{record}/edit'),
        ];
    }
}
