<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Resources\Activities\ActivityResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Rmsramos\Activitylog\ActivitylogPlugin;
use Rmsramos\Activitylog\Helpers\ActivityChanges;
use Spatie\Activitylog\Models\Activity;

class ActivityInfolist
{
    public static function changesSection(Schema $schema)
    {
        return Section::make(__('activitylog::forms.changes'))
            ->headerActions([
                Action::make('restore')
                    ->label(__('activitylog::action.restore'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('primary')
                    ->action(fn (Activity $record) => ActivityResource::restoreActivity($record->id))
                    ->visible(function (Activity $record): bool {
                        return ! ActivitylogPlugin::get()->getIsRestoreActionHidden()
                            && ActivityChanges::changes($record)['old'] !== null
                            && $record->subject !== null
                            && $record->event !== 'deleted';
                    })
                    ->authorize(fn () => auth()->user()?->can('restore_activitylog') ?? false)
                    ->requiresConfirmation(),

                Action::make('edit')
                    ->label(__('activitylog::action.edit'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (Activity $record) => ActivityResource::getResourceUrl($record))
                    ->visible(fn () => ! ActivitylogPlugin::get()->getIsResourceActionHidden())
                    ->authorize(fn (Activity $record) => ActivityResource::canViewResource($record)),

                Action::make('restore_soft_delete')
                    ->label(__('activitylog::action.restore_soft_delete.label'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->visible(function (Activity $record): bool {
                        return ActivityResource::canRestoreSubjectFromSoftDelete($record);
                    })
                    ->action(function (Activity $record) {
                        ActivityResource::restoreSubjectFromSoftDelete($record);
                    })
                    ->authorize(fn () => auth()->user()?->can('restore_activitylog') ?? false)
                    ->requiresConfirmation()
                    ->modalHeading(__('activitylog::action.restore_soft_delete.modal_heading'))
                    ->modalDescription(__('activitylog::action.restore_soft_delete.modal_description')),
            ])
            ->columns()
            ->visible(fn (?Model $record): bool => $record instanceof Activity && ActivityChanges::hasVisibleDetails($record))
            ->schema(function (?Model $record) use ($schema) {
                /** @var Activity|null $record */
                if (! $record instanceof Activity || ! ActivityChanges::hasVisibleDetails($record)) {
                    return [];
                }

                $properties = ActivityChanges::customProperties($record);
                $changes    = ActivityChanges::changes($record);
                $schema     = [];

                if ($properties !== []) {
                    $schema[] = KeyValueEntry::make('properties')
                        ->state(function (KeyValueEntry $component) use ($properties) {
                            return ActivityResource::flattenArrayForKeyValue($properties);
                        })
                        ->label(__('activitylog::forms.fields.properties.label'))
                        ->columnSpan('full')
                        ->disabled();
                }

                if ($old = $changes['old']) {
                    $schema[] = KeyValueEntry::make('old')
                        ->state(function (KeyValueEntry $component) use ($old) {
                            return ActivityResource::flattenArrayForKeyValue(formatCastedAttributes($old, $component->getRecord()));
                        })
                        ->extraAttributes([
                            'class' => 'text-red-500'
                        ])
                        ->label(__('activitylog::forms.fields.old.label'))
                        ->disabled();
                }

                if ($attributes = $changes['attributes']) {
                    $schema[] = KeyValueEntry::make('attributes')
                        ->state(function (KeyValueEntry $component) use ($attributes) {
                            return ActivityResource::flattenArrayForKeyValue(
                                formatCastedAttributes($attributes, $component->getRecord())
                            );
                        })
                        ->extraAttributes([
                            'class' => 'text-emerald-500'
                        ])
                        ->label(__('activitylog::forms.fields.attributes.label'))
                        ->disabled();
                }

                return $schema;
            });
    }
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Flex::make([
                Section::make([
                    TextEntry::make('causer_id')
                        ->formatStateUsing(function ($component, ?Model $record) {
                            $model = $record->causer;

                            $modelResource = filament()->getModelResource($model);

                            if ($modelResource) {
                                $modelResource = app($modelResource);
                                $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                                if ($record->causer_type === User::class && $model->name) {
                                    return $modelResource::getModelLabel() . ' > ' . $model->name;    
                                }
                                return $modelResource::getModelLabel() . ' > ' . $model->{$attr};
                            }

                            return $record?->causer?->name ?? '-';
                        })
                        ->color('info')
                        ->icon(fn($record) => app(filament()->getModelResource($record->causer_type))::getNavigationIcon())
                        ->url(fn($record) => app(filament()->getModelResource($record->causer_type))::getUrl('view', ['record' => $record->causer_id]))
                        ->label(__('activitylog::forms.fields.causer.label')),
                    TextEntry::make('subject_type')
                        ->formatStateUsing(function ($component, ?Model $record, $state) {
                            $model = $record->subject;

                            $modelResource = filament()->getModelResource($model);

                            if ($modelResource) {
                                $modelResource = app($modelResource);
                                $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                                return $modelResource::getModelLabel() . ' > ' . $model->{$attr};
                            }
                            /** @var Activity $record */
                            return $state ? Str::of($state)->afterLast('\\')->headline() . ' # ' . $record->subject_id : '-';
                        })
                        ->color('info')
                        ->icon(fn($record) => app(filament()->getModelResource($record->subject_type))::getNavigationIcon())
                        ->url(fn($record) => app(filament()->getModelResource($record->subject_type))::getUrl('view', ['record' => $record->subject_id]))
                        ->label(__('activitylog::forms.fields.subject_type.label')),

                    TextEntry::make('description')
                        ->label(__('activitylog::forms.fields.description.label'))
                ])->columns(3),
                Section::make([
                    TextEntry::make('log_name')
                        ->formatStateUsing(function (?Model $record): string {
                            /** @var Activity $record */
                            return $record?->log_name ? __('activitylog::action.log_name.' . $record->log_name) : '-';
                        })
                        ->label(__('activitylog::forms.fields.log_name.label')),

                    TextEntry::make('event')
                        ->formatStateUsing(function (?Model $record): string {
                            /** @var Activity $record */
                            return $record?->event ? ucwords(__('activitylog::action.event.' . $record->event)) : '-';
                        })
                        ->label(__('activitylog::forms.fields.event.label')),

                    TextEntry::make('created_at')
                        ->label(__('activitylog::forms.fields.created_at.label'))
                        ->formatStateUsing(function (?Model $record): string {
                            /** @var Activity $record */
                            if (! $record?->created_at) {
                                return '-';
                            }

                            $parser = ActivitylogPlugin::get()->getDateParser();

                            return $parser($record->created_at)
                                ->format(ActivitylogPlugin::get()->getDatetimeFormat());
                        }),
                ])->grow(false),
            ])->from('md'),
            self::changesSection($schema)
        ]);
    }
}