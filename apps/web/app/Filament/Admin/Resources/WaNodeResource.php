<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\WaNodeResource\Pages;
use App\Models\WaNode;
use App\Services\WaEngineClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class WaNodeResource extends Resource
{
    protected static ?string $model = WaNode::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationLabel = 'WA Engine Nodes';

    protected static string | UnitEnum | null $navigationGroup = 'Infrastruktur';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Kode Unik Node')
                ->required()
                ->maxLength(64)
                ->placeholder('worker-sg-2'),

            TextInput::make('name')
                ->label('Nama Server')
                ->required()
                ->maxLength(120)
                ->placeholder('VPS Worker #2'),

            TextInput::make('base_url')
                ->label('Internal Base URL')
                ->url()
                ->required()
                ->placeholder('http://127.0.0.1:8081'),

            TextInput::make('secret_key')
                ->label('WA_INTERNAL_SECRET')
                ->password()
                ->revealable()
                ->required(),

            TextInput::make('max_sessions')
                ->label('Kapasitas Maksimal Sesi WA')
                ->numeric()
                ->default(250)
                ->required(),

            Select::make('status')
                ->options([
                    'online' => 'Online',
                    'maintenance' => 'Maintenance (Jangan terima device baru)',
                    'offline' => 'Offline',
                ])
                ->default('online')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Node')
                    ->weight('bold')
                    ->description(fn (WaNode $record): string => $record->code . ' • ' . $record->base_url),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'online' => 'success',
                        'maintenance' => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('active_sessions_count')
                    ->label('Sesi Aktif')
                    ->formatStateUsing(fn (WaNode $record): string => "{$record->active_sessions_count} / {$record->max_sessions}"),

                TextColumn::make('memory_mb')
                    ->label('RAM Go Engine')
                    ->formatStateUsing(fn ($state): string => $state !== null ? "{$state} MB" : '—'),

                TextColumn::make('last_seen_at')
                    ->label('Heartbeat')
                    ->since()
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('ping')
                    ->label('Cek Kesehatan')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (WaNode $record, WaEngineClient $engine): void {
                        try {
                            $health = $engine->health($record);
                            $ram = round((float) ($health['memory_alloc_mb'] ?? 0), 2);
                            $active = (int) ($health['active_sessions'] ?? 0);

                            $record->update([
                                'status' => 'online',
                                'active_sessions_count' => $active,
                                'memory_mb' => $ram,
                                'last_seen_at' => now(),
                            ]);

                            Notification::make()
                                ->title("Node {$record->name} sehat")
                                ->body("Sesi aktif: {$active} | Alokasi RAM: {$ram} MB")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            $record->update(['status' => 'offline']);
                            Notification::make()
                                ->title('Node tidak dapat dihubungi')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageWaNodes::route('/'),
        ];
    }
}
