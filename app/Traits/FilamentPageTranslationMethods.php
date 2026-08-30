<?php

namespace App\Traits;

use Illuminate\Contracts\Support\Htmlable;

trait FilamentPageTranslationMethods
{
    public function getTitle(): string | Htmlable
    {
        return __(parent::getTitle());
    }

    public static function getNavigationLabel(): string
    {
        return __(parent::getNavigationLabel());
    }
}
