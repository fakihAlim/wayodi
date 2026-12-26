<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlanResource\Pages;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Paket Harga (Plans)';

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen SaaS';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Paket')->required()->maxLength(100),
            TextInput::make('slug')->label('Slug')->required()->maxLength(100),
            TextInput::make('price_monthly')->label('Harga Bulanan (IDR)')->numeric()->default(0)->required(),
            TextInput::make('max_devices')->label('Maks Perangkat (Kosong = Unlimited)')->numeric()->nullable(),
            TextInput::make('monthly_message_limit')->label('Batas Pesan/Bulan (Kosong = Unlimited)')->numeric()->nullable(),
            TextInput::make('max_contacts')->label('Maks Kontak (Kosong = Unlimited)')->numeric()->nullable(),
            TextInput::make('media_retention_days')->label('Retensi Media (Hari)')->numeric()->default(7)->required(),
            Textarea::make('description')->label('Deskripsi')->columnSpanFull(),
            Toggle::make('features.remove_watermark')->label('Tanpa Watermark ("Send by wa.yodi.my.id")')->default(true),
            Toggle::make('is_public')->label('Tampilkan di Halaman Publik SaaS')->default(true),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Paket')->weight('bold'),
                TextColumn::make('price_monthly')
                    ->label('Harga/Bulan')
                    ->formatStateUsing(fn (int $state): string => 'Rp ' . number_format($state, 0, ',', '.')),
                TextColumn::make('max_devices')
                    ->label('Maks Nomor')
                    ->placeholder('Unlimited'),
                TextColumn::make('monthly_message_limit')
                    ->label('Kuota Pesan/Bln')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Unlimited' : number_format($state, 0, ',', '.'))
                    ->placeholder('Unlimited'),
                IconColumn::make('is_public')->label('Publik')->boolean(),
                TextColumn::make('subscriptions_count')->counts('subscriptions')->label('Pelanggan'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePlans::route('/'),
        ];
    }
}
