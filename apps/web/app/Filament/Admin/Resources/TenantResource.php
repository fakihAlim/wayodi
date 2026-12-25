<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TenantResource\Pages;
use App\Models\AuditLog;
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
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'pending_approval' => 'warning',
                        'trialing' => 'info',
                        'expired', 'canceled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending_approval' => 'Menunggu Verifikasi',
                        'active' => 'Aktif',
                        'trialing' => 'Trial',
                        'expired' => 'Kedaluwarsa',
                        'canceled' => 'Ditolak / Batal',
                        default => $state ?: '—',
                    }),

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
                Action::make('approveRegistration')
                    ->label('Verifikasi & Pilih Paket')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Tenant $record): bool => ! $record->is_active || $record->subscription?->status === 'pending_approval')
                    ->schema([
                        Select::make('plan_id')
                            ->label('Pilih Paket')
                            ->options(fn (): array => Plan::query()
                                ->where('is_active', true)
                                ->where('is_public', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->helperText('Pilih Unlimited (tanpa watermark) atau Watermark (otomatis "Send by wa.yodi.my.id").')
                            ->required(),

                        DateTimePicker::make('expires_at')
                            ->label('Berlaku Hingga (Kosong = Tanpa Kedaluwarsa)')
                            ->nullable(),
                    ])
                    ->action(function (Tenant $record, array $data): void {
                        $plan = Plan::query()->find((int) $data['plan_id']);
                        $record->update(['is_active' => true]);
                        $record->owner?->update(['is_active' => true]);

                        $record->subscription()->updateOrCreate(
                            ['tenant_id' => $record->id],
                            [
                                'plan_id' => (int) $data['plan_id'],
                                'status' => 'active',
                                'starts_at' => now(),
                                'expires_at' => $data['expires_at'] ?: null,
                                'messages_used' => 0,
                                'period_resets_at' => now()->addMonth(),
                            ],
                        );

                        AuditLog::record('tenant.verified', $record, [
                            'owner_email' => $record->owner?->email,
                            'plan_slug' => $plan?->slug,
                            'plan_name' => $plan?->name,
                        ], $record->id);

                        Notification::make()
                            ->title('Akun diverifikasi & diaktifkan')
                            ->body("{$record->name} aktif dengan paket " . ($plan?->name ?? '-') . '.')
                            ->success()
                            ->send();
                    }),

                Action::make('rejectRegistration')
                    ->label('Tolak / Nonaktifkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Tenant $record): bool => $record->subscription?->status === 'pending_approval')
                    ->requiresConfirmation()
                    ->action(function (Tenant $record): void {
                        $record->update(['is_active' => false]);
                        $record->owner?->update(['is_active' => false]);
                        $record->subscription()?->update(['status' => 'canceled']);

                        AuditLog::record('tenant.rejected', $record, [
                            'owner_email' => $record->owner?->email,
                        ], $record->id);

                        Notification::make()
                            ->title('Pendaftaran ditolak / dinonaktifkan')
                            ->warning()
                            ->send();
                    }),

                Action::make('assignSubscription')
                    ->label('Ubah Paket / Kuota')
                    ->icon('heroicon-o-credit-card')
                    ->color('info')
                    ->schema([
                        Select::make('plan_id')
                            ->label('Pilih Paket')
                            ->options(fn (Tenant $record): array => Plan::query()
                                ->where(function ($q) use ($record): void {
                                    $q->where(function ($sub): void {
                                        $sub->where('is_active', true)->where('is_public', true);
                                    });
                                    if ($record->subscription?->plan_id) {
                                        $q->orWhere('id', $record->subscription->plan_id);
                                    }
                                })
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->default(fn (Tenant $record) => $record->subscription?->plan_id)
                            ->required(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'pending_approval' => 'Menunggu Verifikasi',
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

                        if ($data['status'] === 'active') {
                            $record->update(['is_active' => true]);
                            $record->owner?->update(['is_active' => true]);
                        }

                        $plan = Plan::query()->find((int) $data['plan_id']);
                        AuditLog::record('tenant.plan_changed', $record, [
                            'plan_slug' => $plan?->slug,
                            'status' => $data['status'],
                        ], $record->id);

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
