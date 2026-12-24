<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AutoReplyRuleResource\Pages;
use App\Models\AutoReplyRule;
use App\Models\Device;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AutoReplyRuleResource extends Resource
{
    protected static ?string $model = AutoReplyRule::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationLabel = 'Autoreply & Sheets';

    protected static ?string $modelLabel = 'Aturan Autoreply';

    protected static ?string $pluralModelLabel = 'Autoreply Keyword & Google Sheets';

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Aturan Balasan Otomatis')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Aturan')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('Info Harga Produk'),

                    Select::make('device_id')
                        ->label('Perangkat (Kosong = Semua)')
                        ->options(function (): array {
                            $tenant = Filament::getTenant();
                            if (! $tenant) {
                                return [];
                            }

                            return Device::query()
                                ->where('tenant_id', $tenant->id)
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->nullable()
                        ->placeholder('Semua perangkat'),

                    Select::make('match_type')
                        ->label('Tipe Pencocokan')
                        ->options([
                            'contains' => 'Mengandung kata (contains)',
                            'exact' => 'Persis sama (exact)',
                            'starts_with' => 'Diawali kata (starts_with)',
                            'regex' => 'Regex',
                        ])
                        ->default('contains')
                        ->required(),

                    TextInput::make('keyword')
                        ->label('Kata Kunci Pemicu')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('harga'),

                    Textarea::make('response_text')
                        ->label('Teks Balasan (Opsional jika pakai Sheets)')
                        ->rows(4)
                        ->helperText('Mendukung variabel {name} dan {phone}.')
                        ->columnSpanFull(),

                    TextInput::make('sheet_csv_url')
                        ->label('URL CSV Google Sheets Publik (Opsional)')
                        ->url()
                        ->maxLength(500)
                        ->helperText('Format 2 kolom: keyword,reply. Memerlukan fitur paket autoreply_spreadsheet.')
                        ->columnSpanFull(),

                    TextInput::make('priority')
                        ->label('Prioritas (Kecil = Lebih Awal)')
                        ->numeric()
                        ->default(100)
                        ->minValue(1)
                        ->maxValue(9999),

                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true),

                    Toggle::make('stop_on_match')
                        ->label('Berhenti setelah cocok')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority')
            ->columns([
                TextColumn::make('priority')->label('#')->sortable(),
                TextColumn::make('name')->label('Aturan')->weight('bold')->searchable(),
                TextColumn::make('match_type')->label('Match')->badge(),
                TextColumn::make('keyword')->label('Keyword')->searchable(),
                TextColumn::make('device.name')->label('Perangkat')->placeholder('Semua'),
                IconColumn::make('sheet_csv_url')
                    ->label('Sheets')
                    ->boolean()
                    ->state(fn (AutoReplyRule $record): bool => ! empty($record->sheet_csv_url)),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAutoReplyRules::route('/'),
        ];
    }
}
