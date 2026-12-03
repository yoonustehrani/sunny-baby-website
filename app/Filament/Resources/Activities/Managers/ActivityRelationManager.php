<?php

namespace App\Filament\Resources\Activities\Managers;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\Schemas\ActivityInfolist;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Rmsramos\Activitylog\ActivitylogPlugin;

class ActivityRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $recordTitleAttribute = 'description';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return static::$title ?? (string) str(ActivitylogPlugin::get()->getPluralLabel())
            ->kebab()
            ->replace('-', ' ')
            ->headline();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components(fn(Schema $schema) => [
            ActivityInfolist::changesSection($schema)
        ]);
    }

    public function table(Table $table): Table
    {
        return ActivityResource::table(
            $table
                ->heading(ActivitylogPlugin::get()->getPluralLabel())
                ->recordActions([
                    ViewAction::make(),
                ])
        );
    }
}
