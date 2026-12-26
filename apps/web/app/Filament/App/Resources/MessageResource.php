<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\MessageResource\Pages;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Message;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Riwayat Pesan';

    protected static ?string $modelLabel = 'Pesan';

    protected static ?string $pluralModelLabel = 'Status & Riwayat Pengiriman';

    protected static string | UnitEnum | null $navigationGroup = 'Harian';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return null;
        }

        $failed = Message::query()
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->where('status', 'failed')
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        return $failed > 0 ? ($failed > 99 ? '99+' : (string) $failed) : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail & Jejak Waktu Pengiriman')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('id')->label('Message ID')->copyable(),
                        TextEntry::make('device.name')->label('Perangkat'),
                        TextEntry::make('status')->label('Status Terkini')->badge(),
                        TextEntry::make('direction')->label('Arah'),
                        TextEntry::make('phone_number')->label('Nomor Tujuan / Pengirim')->copyable(),
                        TextEntry::make('type')->label('Tipe Pesan'),
                        TextEntry::make('queued_at')->label('Masuk Antrean')->dateTime('d M Y H:i:s')->placeholder('—'),
                        TextEntry::make('sent_at')->label('Terkirim (Sent ✓)')->dateTime('d M Y H:i:s')->placeholder('—'),
                        TextEntry::make('delivered_at')->label('Diterima HP (Delivered ✓✓)')->dateTime('d M Y H:i:s')->placeholder('—'),
                        TextEntry::make('read_at')->label('Dibaca (Read ✓✓ Biru)')->dateTime('d M Y H:i:s')->placeholder('—'),
                        TextEntry::make('wa_message_id')->label('WhatsApp Server ID')->placeholder('—')->copyable(),
                        TextEntry::make('source')->label('Sumber'),
                        TextEntry::make('is_revoked')
                            ->label('Status Hapus')
                            ->badge()
                            ->color(fn (bool $state): string => $state ? 'danger' : 'gray')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Dihapus pengirim (tetap tersimpan)' : 'Normal'),
                        TextEntry::make('revoked_at')->label('Waktu Dihapus')->dateTime('d M Y H:i:s')->placeholder('—')->visible(fn (Message $record): bool => (bool) $record->is_revoked),
                        TextEntry::make('revoked_by')->label('Dihapus Oleh')->placeholder('—')->visible(fn (Message $record): bool => (bool) $record->is_revoked),
                    ]),

                    TextEntry::make('body')
                        ->label('Isi Pesan / Caption')
                        ->placeholder('—')
                        ->columnSpanFull(),

                    TextEntry::make('metadata.original_body')
                        ->label('Teks Sebelum Diedit')
                        ->visible(fn (Message $record): bool => is_array($record->metadata) && ! empty($record->metadata['original_body']))
                        ->columnSpanFull(),

                    TextEntry::make('metadata.media_download_error')
                        ->label('Info Gagal Unduh Media')
                        ->color('danger')
                        ->visible(fn (Message $record): bool => is_array($record->metadata) && ! empty($record->metadata['media_download_error']))
                        ->columnSpanFull(),

                    ViewEntry::make('media_preview')
                        ->label('Lampiran Gambar / Media')
                        ->view('filament.app.infolists.message-media')
                        ->visible(fn (Message $record): bool => $record->hasMedia())
                        ->columnSpanFull(),

                    TextEntry::make('error_message')
                        ->label('Keterangan Error')
                        ->placeholder('Tidak ada error')
                        ->color('danger')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['contact:id,name', 'device:id,name']))
            ->poll('6s')
            ->defaultPaginationPageOption(15)
            ->paginated([15, 25, 50])
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M H:i:s')
                    ->sortable(),

                TextColumn::make('direction')
                    ->label('Arah')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'outbound' ? 'primary' : 'info')
                    ->formatStateUsing(fn (string $state): string => $state === 'outbound' ? 'Keluar' : 'Masuk'),

                TextColumn::make('device.name')
                    ->label('Perangkat')
                    ->toggleable(),

                TextColumn::make('phone_number')
                    ->label('Nomor')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Message $record): ?string => $record->contact?->name ?? $record->sender_name),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('body')
                    ->label('Isi Pesan')
                    ->limit(48)
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status Pengiriman')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'queued', 'processing' => 'warning',
                        'sent' => 'primary',
                        'delivered' => 'info',
                        'read', 'received' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'queued' => 'Queued (Antre)',
                        'processing' => 'Sending...',
                        'sent' => 'Sent ✓',
                        'delivered' => 'Delivered ✓✓',
                        'read' => 'Read ✓✓',
                        'received' => 'Received (Masuk)',
                        'failed' => 'Failed ✕',
                        default => $state,
                    })
                    ->description(function (Message $record): ?string {
                        if ($record->is_internal_note) {
                            return 'Catatan internal CS';
                        }
                        if ($record->is_revoked) {
                            return 'Dihapus pengirim (tetap tersimpan)';
                        }
                        if ($record->is_edited) {
                            return 'Pernah diedit';
                        }
                        return null;
                    }),
            ])
            ->filters([
                SelectFilter::make('device_id')
                    ->label('Perangkat')
                    ->relationship(
                        name: 'device',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn ($query) => $query->where('tenant_id', Filament::getTenant()?->getKey()),
                    ),

                SelectFilter::make('direction')
                    ->label('Arah Pesan')
                    ->options([
                        'outbound' => 'Keluar (Outbound)',
                        'inbound' => 'Masuk (Inbound)',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),

                Action::make('retryMessage')
                    ->label('Kirim Ulang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (Message $record): bool => $record->direction === 'outbound' && $record->status === 'failed')
                    ->action(function (Message $record): void {
                        $record->update([
                            'status' => 'queued',
                            'error_message' => null,
                            'failed_at' => null,
                            'queued_at' => now(),
                        ]);

                        SendWhatsAppMessageJob::dispatch($record->id)->onQueue('wa-priority');

                        Notification::make()
                            ->title('Pesan dimasukkan kembali ke antrean kirim')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMessages::route('/'),
        ];
    }
}
