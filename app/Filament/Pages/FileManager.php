<?php

namespace App\Filament\Pages;

use App\Traits\FilamentPageTranslationMethods;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FileManager extends Page
{
    use FilamentPageTranslationMethods, HasPageShield;

    protected string $view = 'filament.pages.file-manager';

    protected static string|null|BackedEnum $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?int $navigationSort = 4;
}
