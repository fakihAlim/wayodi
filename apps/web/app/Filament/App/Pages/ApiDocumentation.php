<?php

namespace App\Filament\App\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class ApiDocumentation extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-code-bracket-square';

    protected static ?string $navigationLabel = 'REST API';

    protected static ?string $title = 'Dokumentasi REST API v1 & Webhook';

    protected static string | UnitEnum | null $navigationGroup = 'Developer';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.app.pages.api-documentation';

    public string $activeSection = 'messages';
}
