<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    #[Override]
    public function table(Table $table): Table
    {
        return ActivityResource::table($table);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
