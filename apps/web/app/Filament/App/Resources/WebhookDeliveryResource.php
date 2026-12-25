<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\WebhookDeliveryResource\Pages;
use App\Jobs\DispatchWebhookJob;
use App\Models\WebhookDelivery;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class WebhookDeliveryResource extends Resource
{
    protected static ?string $model = WebhookDelivery::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-arrow-up-right';

    protected static ?string $navigationLabel = 'Log Webhook';

    protected static ?string $modelLabel = 'Log Webhook';

    protected static ?string $pluralModelLabel = 'Log Pengiriman Webhook';

    protected static string | UnitEnum | null $navigationGroup = 'Developer';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return null;
        }

        $failed = WebhookDelivery::query()
            ->where('tenant_id', $tenant->id)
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
            Section::make('Detail Pengiriman Webhook')
                ->schema([
                    TextEntry::make('id')->label('Delivery ID')->copyable(),
                    TextEntry::make('event')->label('Event')->badge(),
                    TextEntry::make('target_url')->label('Target URL')->copyable(),
                    TextEntry::make('http_status')->label('Kode HTTP Respons')->placeholder('Timeout / Connection Error'),
                    TextEntry::make('attempt')->label('Percobaan Ke'),
                    TextEntry::make('status')->label('Status')->badge(),
                    TextEntry::make('payload')
                        ->label('JSON Payload')
                        ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '')
                        ->columnSpanFull(),
                    TextEntry::make('response_excerpt')
                        ->label('Cuplikan Respons Server Tujuan')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([15, 25, 50])
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M H:i:s')
                    ->sortable(),

                TextColumn::make('device.name')
                    ->label('Perangkat'),

                TextColumn::make('event')
                    ->label('Event')
                    ->badge()
                    ->color('info'),

                TextColumn::make('target_url')
                    ->label('URL Tujuan')
                    ->limit(40),

                TextColumn::make('http_status')
                    ->label('HTTP')
                    ->badge()
                    ->placeholder('ERR')
                    ->color(fn (?int $state): string => ($state !== null && $state >= 200 && $state < 300) ? 'success' : 'danger'),

                TextColumn::make('attempt')
                    ->label('Try'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'pending' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'success' => 'Sukses (2xx)',
                        'pending' => 'Pending / Retry',
                        'failed' => 'Gagal',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Inspect'),

                Action::make('retry')
                    ->label('Kirim Ulang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->action(function (WebhookDelivery $record): void {
                        $record->update(['status' => 'pending']);

                        DispatchWebhookJob::dispatch(
                            deviceId: $record->device_id,
                            event: $record->event,
                            payload: $record->payload ?? [],
                            messageId: $record->message_id,
                            existingDeliveryId: $record->id,
                        )->onQueue('webhooks');

                        Notification::make()
                            ->title('Webhook dijadwalkan ulang untuk dikirim')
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
            'index' => Pages\ListWebhookDeliveries::route('/'),
        ];
    }
}
