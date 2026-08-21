<?php

namespace App\Filament\Pages;

use App\Traits\FilamentPageTranslationMethods;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FileManager extends Page
{
    use FilamentPageTranslationMethods;

    protected string $view = 'filament.pages.file-manager';

    protected static string|null|BackedEnum $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    public static function canAccess(): bool
    {
        return true;
    }
}
