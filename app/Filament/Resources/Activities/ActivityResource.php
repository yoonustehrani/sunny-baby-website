<?php

namespace App\Filament\Resources\Activities;

// use Filament\Tables\Table;
// use Override;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;
use Rmsramos\Activitylog\Resources\Activitylog\ActivitylogResource;
use Rmsramos\Activitylog\Resources\Activitylog\Pages\ViewActivitylog;

class ActivityResource extends ActivitylogResource
{
    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view'  => ViewActivitylog::route('/{record}'),
        ];
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('row')
                ->translateLabel()
                ->rowIndex(),
            static::getSubjectTypeColumnComponent()
            ->url(function ($state, Model $record) {
                return filament()->getResourceUrl($state, 'view', ['record' => $record->subject_id]);
            })
            ->formatStateUsing(function ($state, Model $record) {
                $modelResource = filament()->getModelResource($state);
                if ($modelResource) {
                    $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                    return $modelResource::getModelLabel() . ' > ' . $record->subject->{$attr};
                }
                // dd(filament()->getResourceUrl($state));
                /** @var Activity $record */
                if (! $state) {
                    return '-';
                }

                $subjectInfo = \Str::of($state)->afterLast('\\')->headline() . ' # ' . $record->subject_id;

                if ($record->subject) {
                    if (method_exists($record->subject, 'trashed') && $record->subject->trashed()) {
                        $subjectInfo .= __('activitylog::tables.columns.subject_type.soft_deleted');
                    }
                } else {
                    $subjectInfo .= __('activitylog::tables.columns.subject_type.deleted');
                }

                return $subjectInfo;
            }),
            parent::getEventColumnComponent(),
            static::getCauserNameColumnComponent()->url(function ($state, Model $record) {
                return filament()->getResourceUrl($record::class, 'view', ['record' => $record->id]);
            }),
            static::getPropertiesColumnComponent(),
            static::getCreatedAtColumnComponent(),
            parent::getLogNameColumnComponent()->toggleable(isToggledHiddenByDefault: true),
        ])
        ->recordActions([
            ViewAction::make()
        ]);
    }
}
