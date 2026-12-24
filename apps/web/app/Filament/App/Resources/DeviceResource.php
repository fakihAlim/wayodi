<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\DeviceResource\Pages;
use App\Models\AuditLog;
use App\Models\Device;
use App\Services\WaEngineClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationLabel = 'Perangkat WhatsApp';

    protected static ?string $modelLabel = 'Perangkat';

    protected static ?string $pluralModelLabel = 'Perangkat WhatsApp';

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Perangkat')
                ->description('Beri nama label untuk nomor operasional ini (contoh: WA Notifikasi Order, WA OTP).')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Label Perangkat')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('WA Notifikasi Utama'),
                ]),

            Section::make('Proteksi Anti-Ban & Antrean Pengiriman')
                ->description('Mengatur jeda antar-pesan keluar pada nomor yang sama agar aman dari pembatasan WhatsApp.')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('min_delay_sec')
                            ->label('Jeda Minimum (Detik)')
                            ->numeric()
                            ->default(2)
                            ->minValue(0)
                            ->maxValue(120)
                            ->required(),

                        TextInput::make('max_delay_sec')
                            ->label('Jeda Maksimum (Detik)')
                            ->numeric()
                            ->default(5)
                            ->minValue(0)
                            ->maxValue(300)
                            ->required(),
                    ]),

                    Toggle::make('simulate_typing')
                        ->label('Simulasikan indikator "Sedang mengetik..." sebelum pesan dikirim')
                        ->default(false),
                ]),

            Section::make('Integrasi Webhook ke Sistem Lain')
                ->description('Sistem akan menembakkan HTTP POST ber-tanda tangan HMAC-SHA256 ke URL ini secara real-time.')
                ->schema([
                    TextInput::make('webhook_url')
                        ->label('Webhook URL Tujuan')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://aplikasi-anda.com/api/wa-webhook'),

                    CheckboxList::make('webhook_events')
                        ->label('Event yang Dikirim ke Webhook')
                        ->options([
                            'message.received' => 'Pesan Masuk (message.received)',
                            'message.status' => 'Perubahan Status Pengiriman: Sent / Delivered / Read / Failed (message.status)',
                            'device.status' => 'Perubahan Koneksi Perangkat (device.status)',
                        ])
                        ->default(['message.received', 'message.status', 'device.status']),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Perangkat')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Device $record): string => $record->push_name ? "Profil: {$record->push_name}" : 'Belum tertaut'),

                TextColumn::make('phone_number')
                    ->label('Nomor WhatsApp')
                    ->placeholder('—')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status Koneksi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'connected' => 'success',
                        'connecting', 'qr_waiting', 'pairing_waiting' => 'warning',
                        'logged_out' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'connected' => 'Terhubung',
                        'connecting' => 'Menghubungkan...',
                        'qr_waiting' => 'Menunggu Scan QR',
                        'pairing_waiting' => 'Menunggu Pairing Code',
                        'logged_out' => 'Logout',
                        default => 'Terputus',
                    }),

                TextColumn::make('api_token_prefix')
                    ->label('API Token')
                    ->formatStateUsing(fn (string $state): string => $state . '••••••••••••'),

                TextColumn::make('min_delay_sec')
                    ->label('Jeda Anti-Ban')
                    ->formatStateUsing(fn (Device $record): string => "{$record->min_delay_sec}–{$record->max_delay_sec} dtk"),

                TextColumn::make('last_connected_at')
                    ->label('Terakhir Online')
                    ->since()
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('connect')
                    ->label(fn (Device $record): string => $record->status === 'connected' ? 'Detail Sesi' : 'Tautkan WA')
                    ->icon('heroicon-o-qr-code')
                    ->color(fn (Device $record): string => $record->status === 'connected' ? 'gray' : 'success')
                    ->url(fn (Device $record): string => static::getUrl('connect', ['record' => $record])),

                Action::make('showToken')
                    ->label('API Token & Secret')
                    ->icon('heroicon-o-key')
                    ->color('info')
                    ->schema([
                        TextInput::make('plain_api_token')
                            ->label('Bearer API Token (Salin untuk header Authorization)')
                            ->default(fn (Device $record): string => $record->revealApiToken())
                            ->readOnly()
                            ->copyable(),

                        TextInput::make('plain_webhook_secret')
                            ->label('Webhook HMAC Secret (X-Webhook-Signature)')
                            ->default(fn (Device $record): string => (string) $record->webhook_secret)
                            ->readOnly()
                            ->copyable(),
                    ])
                    ->modalHeading('Kredensial Integrasi API & Webhook')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->extraModalFooterActions([
                        Action::make('regenerateToken')
                            ->label('Putar Ulang (Reset) API Token')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->action(function (Device $record): void {
                                $record->assignFreshApiToken();
                                $record->save();
                                AuditLog::record('device.token_rotated', $record, ['name' => $record->name]);

                                Notification::make()
                                    ->title('API Token baru berhasil dibuat')
                                    ->body('Pastikan memperbarui token pada aplikasi eksternal Anda.')
                                    ->success()
                                    ->send();
                            }),
                    ]),

                Action::make('logoutDevice')
                    ->label('Logout WA')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('danger')
                    ->visible(fn (Device $record): bool => $record->status === 'connected')
                    ->requiresConfirmation()
                    ->action(function (Device $record, WaEngineClient $engine): void {
                        try {
                            $engine->disconnect($record, logout: true);
                            $record->update([
                                'status' => 'logged_out',
                                'last_qr_code' => null,
                                'last_pairing_code' => null,
                            ]);
                            AuditLog::record('device.logged_out', $record, ['name' => $record->name, 'phone' => $record->phone_number]);
                            Notification::make()->title('Perangkat berhasil di-logout')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal logout')->body($e->getMessage())->danger()->send();
                        }
                    }),

                EditAction::make(),
                DeleteAction::make()
                    ->before(function (Device $record): void {
                        AuditLog::record('device.deleted', $record, ['name' => $record->name, 'phone' => $record->phone_number]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
            'connect' => Pages\ConnectDevice::route('/{record}/connect'),
        ];
    }
}
