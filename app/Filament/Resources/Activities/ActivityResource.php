<?php

namespace App\Filament\Resources\Activities;

// use Filament\Tables\Table;
// use Override;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Override;
use Rmsramos\Activitylog\Resources\Activitylog\ActivitylogResource;

class ActivityResource extends ActivitylogResource
{
    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view'  => ViewActivity::route('/{record}'),
        ];
    }

    #[Override]
    public static function shouldSkipAuthorization(): bool
    {
        return false;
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
            ->color('info')
            ->formatStateUsing(function ($state, Model $record) {
                $modelResource = filament()->getModelResource($state);
                if ($modelResource && !is_null($record->subject)) {
                    $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                    return $modelResource::getModelLabel() . ' > ' . $record->subject->{$attr};
                }
                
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
            parent::getEventColumnComponent()
                ->color(fn (?string $state): string => match ($state) {
                    'draft'    => 'gray',
                    'updated'  => 'warning',
                    'created'  => 'success',
                    'deleted'  => 'danger',
                    'restored' => 'info',
                    'login' => 'success',
                    'logout' => 'gray',
                    default    => 'primary',
                }),
            static::getCauserNameColumnComponent()
                ->getStateUsing(function (Model $record) {
                    /** @var Activity $record */
                    if ($record->causer_id === null || $record->causer === null) {
                        return new HtmlString('&mdash;');
                    }

                    $modelResource = filament()->getModelResource($record->causer::class);

                    if ($modelResource) {
                        $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                        return $modelResource::getModelLabel() . ' > ' . $record->causer->{$attr};
                    }
                    
                    return $record->causer->name ?? new HtmlString('&mdash;');
                })
                ->url(function ($state, Model $record) {
                    if ($record->causer) {
                        return filament()->getResourceUrl($record->causer::class, 'view', ['record' => $record->causer_id]);
                    }
                    return false;
                })
                ->color('info'),
            static::getPropertiesColumnComponent(),
            static::getCreatedAtColumnComponent(),
            parent::getLogNameColumnComponent()
                ->formatStateUsing(fn ($state) => $state ? __('activitylog::action.log_name.' . $state) : '-'),
            // ->toggleable(isToggledHiddenByDefault: true)
        ])
        ->recordActions([
            ViewAction::make()
        ]);
    }
}
