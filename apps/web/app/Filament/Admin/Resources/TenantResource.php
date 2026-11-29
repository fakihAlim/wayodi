<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TenantResource\Pages;
use App\Models\Plan;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Workspace Pelanggan';

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen SaaS';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Workspace')->required(),
            TextInput::make('slug')->label('Slug URL')->required(),
            Toggle::make('is_active')->label('Workspace Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Workspace')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (Tenant $record): string => $record->owner?->email ?? '—'),

                TextColumn::make('subscription.plan.name')
                    ->label('Paket Aktif')
                    ->badge()
                    ->placeholder('Tanpa Paket'),

                TextColumn::make('subscription.status')
                    ->label('Status Paket')
                    ->badge(),

                TextColumn::make('subscription.messages_used')
                    ->label('Pesan Terpakai')
                    ->numeric(),

                TextColumn::make('devices_count')
                    ->counts('devices')
                    ->label('Perangkat'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('assignSubscription')
                    ->label('Ubah Paket / Kuota')
                    ->icon('heroicon-o-ArrowsRightLeft')
                    ->icon('heroicon-o-credit-card')
                    ->color('info')
                    ->schema([
                        Select::make('plan_id')
                            ->label('Pilih Paket')
                            ->options(fn (): array => Plan::query()->pluck('name', 'id')->all())
                            ->default(fn (Tenant $record) => $record->subscription?->plan_id)
                            ->required(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'trialing' => 'Trialing',
                                'expired' => 'Expired',
                                'canceled' => 'Canceled',
                            ])
                            ->default(fn (Tenant $record) => $record->subscription?->status ?? 'active')
                            ->required(),

                        DateTimePicker::make('expires_at')
                            ->label('Berlaku Hingga (Kosong = Tanpa Kedaluwarsa)')
                            ->default(fn (Tenant $record) => $record->subscription?->expires_at),

                        Toggle::make('reset_quota')
                            ->label('Reset pemakaian pesan bulan ini ke 0')
                            ->default(false),
                    ])
                    ->action(function (Tenant $record, array $data): void {
                        $updates = [
                            'plan_id' => (int) $data['plan_id'],
                            'status' => $data['status'],
                            'expires_at' => $data['expires_at'] ?: null,
                        ];

                        if (! empty($data['reset_quota'])) {
                            $updates['messages_used'] = 0;
                            $updates['period_resets_at'] = now()->addMonth();
                        }

                        $record->subscription()->updateOrCreate(
                            ['tenant_id' => $record->id],
                            $updates + ['starts_at' => $record->subscription?->starts_at ?? now()],
                        );

                        Notification::make()->title('Paket workspace berhasil diperbarui')->success()->send();
                    }),

                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTenants::route('/'),
        ];
    }
}
