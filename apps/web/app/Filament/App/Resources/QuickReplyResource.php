<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\QuickReplyResource\Pages;
use App\Models\QuickReply;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class QuickReplyResource extends Resource
{
    protected static ?string $model = QuickReply::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationLabel = 'Balasan Cepat';

    protected static ?string $modelLabel = 'Balasan Cepat';

    protected static ?string $pluralModelLabel = 'Template Balasan Cepat (CS)';

    protected static string | UnitEnum | null $navigationGroup = 'Tim & CS';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('shortcut')
                ->label('Shortcut (tanpa /)')
                ->required()
                ->maxLength(60)
                ->placeholder('salam'),

            TextInput::make('title')
                ->label('Judul Singkat')
                ->required()
                ->maxLength(120)
                ->placeholder('Salam Pembuka'),

            Textarea::make('body')
                ->label('Isi Template Pesan')
                ->required()
                ->rows(4)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('shortcut')
            ->columns([
                TextColumn::make('shortcut')
                    ->label('Shortcut')
                    ->formatStateUsing(fn (string $state): string => '/' . $state)
                    ->badge()
                    ->searchable(),
                TextColumn::make('title')->label('Judul')->weight('bold')->searchable(),
                TextColumn::make('body')->label('Isi')->limit(60),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageQuickReplies::route('/'),
        ];
    }
}
