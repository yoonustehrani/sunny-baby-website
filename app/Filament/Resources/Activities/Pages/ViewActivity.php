<?php

namespace App\Filament\Resources\Activities\Pages;

use Override;
use App\Filament\Resources\Activities\ActivityResource;
use Filament\Resources\Pages\ViewRecord;

class ViewActivity extends ViewRecord
{
    #[Override]
    public static function getResource(): string
    {
        return ActivityResource::class;
    }
}
