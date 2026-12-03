<?php

namespace App\Filament\Resources\Activities;

use App\Enums\LogName;
use App\Filament\Resources\Activities\Managers\ActivityRelationManager;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Filament\Resources\Activities\Schemas\ActivityForm;
use App\Filament\Resources\Activities\Schemas\ActivityInfolist;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;
use Rmsramos\Activitylog\Resources\Activitylog\ActivitylogResource;
use Spatie\Activitylog\Models\Activity;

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
    public static function form(Schema $schema): Schema
    {
        return ActivityForm::configure($schema);
    }

    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return ActivityInfolist::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('log_name')
                    ->label('گروه')
                    ->state(fn ($record) => LogName::tryFrom(lcfirst($record->log_name)))
                    ->placeholder('-')
                    ->badge(),
                parent::getEventColumnComponent()
                    ->color(fn (?string $state): string => match ($state) {
                        'draft'    => 'gray',
                        'updated'  => 'warning',
                        'created'  => 'success',
                        'deleted'  => 'danger',
                        'restored' => 'info',
                        'logout' => 'danger',
                        'login' => 'success',
                        default    => 'primary',
                    }),
                TextColumn::make('subject_type')
                    ->wrap()
                    ->label(__('activitylog::tables.columns.subject_type.label'))
                    ->formatStateUsing(function ($state, Model $record) {
                        /** @var Activity $record */
                        if (! $state) {
                            return '-';
                        }

                        $model = $record->subject;
                        $id = $record->subject_id;

                        $modelResource = filament()->getModelResource($model);

                        if ($modelResource) {
                            $modelResource = app($modelResource);
                            $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                            return $modelResource::getModelLabel() . ' > ' . $model->{$attr};
                        }

                        $subjectInfo = str($state)->afterLast('\\')->headline() . ' # ' . $id;

                        if ($model) {
                            if (method_exists($model, 'trashed') && $model->trashed()) {
                                $subjectInfo .= __('activitylog::tables.columns.subject_type.soft_deleted');
                            }
                        } else {
                            $subjectInfo .= __('activitylog::tables.columns.subject_type.deleted');
                        }

                        return $subjectInfo;
                    })
                    // ->searchable()
                    ->icon(fn($record) => app(filament()->getModelResource($record->subject_type))::getNavigationIcon())
                    ->hidden(fn ($livewire) => $livewire instanceof ActivityRelationManager),
                TextColumn::make('causer_type')
                    ->wrap()
                    ->label(__('activitylog::tables.columns.causer.label'))
                    ->formatStateUsing(function ($state, Model $record) {
                        /** @var Activity $record */
                        if (! $state) {
                            return '-';
                        }

                        $model = $record->causer;
                        $id = $record->causer_id;

                        $modelResource = filament()->getModelResource($model);

                        if ($modelResource) {
                            $modelResource = app($modelResource);
                            $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                            return $modelResource::getModelLabel() . ' > ' . $model->{$attr};
                        }

                        $causerInfo = str($state)->afterLast('\\')->headline() . ' # ' . $id;

                        if ($model) {
                            if (method_exists($model, 'trashed') && $model->trashed()) {
                                $causerInfo .= __('activitylog::tables.columns.causer.soft_deleted');
                            }
                        } else {
                            $causerInfo .= __('activitylog::tables.columns.causer.deleted');
                        }

                        return $causerInfo;
                    })
                    // ->searchable()
                    ->icon(fn($record) => app(filament()->getModelResource($record->causer_type))::getNavigationIcon()),
                parent::getPropertiesColumnComponent(),
                parent::getCreatedAtColumnComponent(),
            ])
            ->defaultSort(
                config('filament-activitylog.resources.default_sort_column', 'created_at'),
                config('filament-activitylog.resources.default_sort_direction', 'desc')
            )
            ->filters([
                static::getDateFilterComponent(),
                static::getEventFilterComponent(),
                static::getLogNameFilterComponent(),
            ]);
    }
}
