<?php

namespace App\Filament\App\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class ApiDocumentation extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-code-bracket-square';

    protected static ?string $navigationLabel = 'Dokumentasi REST API';

    protected static ?string $title = 'Dokumentasi Integrasi REST API v1 & Webhook';

    protected static string | UnitEnum | null $navigationGroup = 'Integrasi & API';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.app.pages.api-documentation';
}
