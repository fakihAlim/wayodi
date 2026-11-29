<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\ContactGroupResource\Pages;
use App\Models\ContactGroup;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContactGroupResource extends Resource
{
    protected static ?string $model = ContactGroup::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Grup / Label Kontak';

    protected static ?string $modelLabel = 'Grup Kontak';

    protected static ?string $pluralModelLabel = 'Grup Kontak';

    protected static string | UnitEnum | null $navigationGroup = 'Buku Kontak';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama Grup / Label')
                ->required()
                ->maxLength(80)
                ->placeholder('Pelanggan VIP'),

            Select::make('color')
                ->label('Warna Badge')
                ->options([
                    'primary' => 'Hijau (Primary)',
                    'info' => 'Biru (Info)',
                    'warning' => 'Kuning (Warning)',
                    'danger' => 'Merah (Danger)',
                    'gray' => 'Abu-abu',
                ])
                ->default('primary')
                ->required(),

            Textarea::make('description')
                ->label('Keterangan')
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Grup')
                    ->badge()
                    ->color(fn (ContactGroup $record): string => $record->color ?: 'primary')
                    ->searchable(),

                TextColumn::make('contacts_count')
                    ->counts('contacts')
                    ->label('Jumlah Kontak'),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->placeholder('—'),
            ])
            ->recordActions([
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
            'index' => Pages\ManageContactGroups::route('/'),
        ];
    }
}
