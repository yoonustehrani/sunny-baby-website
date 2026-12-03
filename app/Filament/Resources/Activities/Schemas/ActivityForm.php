<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Resources\Activities\ActivityResource;
use App\HasAttributeKeyLabels;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Rmsramos\Activitylog\ActivitylogPlugin;
use Rmsramos\Activitylog\Helpers\ActivityChanges;
use Spatie\Activitylog\Models\Activity;

if (! function_exists('formatCastedAttributes')) {
    function formatCastedAttributes(array $attributes, Model $record): array {
        $subjectClass = $record->subject_type;

        if (! $subjectClass || ! class_exists($subjectClass)) {
            return $attributes;
        }

        $model = new $subjectClass;
        $model->setRawAttributes($attributes);

        return collect($attributes)->mapWithKeys(function ($value, $key) use ($model) {
            $casted = $model->getAttribute($key);

            // Convert casted objects/enums into printable values for the KeyValue field
            $formatted = match (true) {
                $casted instanceof HasLabel => $casted->getLabel(),
                $casted instanceof \BackedEnum => $casted->value,
                $casted instanceof \UnitEnum => $casted->name,
                $casted instanceof \DateTimeInterface => $casted->format('Y-m-d H:i:s'),
                is_array($casted), is_object($casted) => json_encode($casted),
                default => $casted,
            };

            if ($model instanceof HasAttributeKeyLabels) {
                $key = $model->getAttributeKeyLabels()[$key] ?? $key;
            };

            return [$key => $formatted];
        })->all();
    }
}

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Flex::make([
                    Section::make([
                        TextInput::make('causer_id')
                            ->afterStateHydrated(function ($component, ?Model $record) {
                                return $component->state($record?->causer?->name ?? '-');
                            })
                            ->label(__('activitylog::forms.fields.causer.label')),

                        TextInput::make('subject_type')
                            ->afterStateHydrated(function ($component, ?Model $record, $state) {
                                /** @var Activity $record */
                                return $state ? $component->state(Str::of($state)->afterLast('\\')->headline() . ' # ' . $record->subject_id) : $component->state('-');
                            })
                            ->label(__('activitylog::forms.fields.subject_type.label')),

                        Textarea::make('description')
                            ->label(__('activitylog::forms.fields.description.label'))
                            ->rows(2)
                            ->columnSpan('full'),
                    ]),
                    Section::make([
                        TextEntry::make('log_name')
                            ->state(function (?Model $record): string {
                                /** @var Activity $record */
                                return $record?->log_name ? ucwords($record->log_name) : '-';
                            })
                            ->label(__('activitylog::forms.fields.log_name.label')),

                        TextEntry::make('event')
                            ->state(function (?Model $record): string {
                                /** @var Activity $record */
                                return $record?->event ? ucwords(__('activitylog::action.event.' . $record->event)) : '-';
                            })
                            ->label(__('activitylog::forms.fields.event.label')),

                        TextEntry::make('created_at')
                            ->label(__('activitylog::forms.fields.created_at.label'))
                            ->state(function (?Model $record): string {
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

                Section::make(__('activitylog::forms.changes'))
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
                    ->schema(function (?Model $record) {
                        /** @var Activity|null $record */
                        if (! $record instanceof Activity || ! ActivityChanges::hasVisibleDetails($record)) {
                            return [];
                        }

                        $properties = ActivityChanges::customProperties($record);
                        $changes    = ActivityChanges::changes($record);
                        $schema     = [];

                        if ($properties !== []) {
                            $schema[] = KeyValue::make('properties')
                                ->afterStateHydrated(function (KeyValue $component) use ($properties) {
                                    $component->state(ActivityResource::flattenArrayForKeyValue($properties));
                                })
                                ->label(__('activitylog::forms.fields.properties.label'))
                                ->columnSpan('full')
                                ->disabled();
                        }

                        if ($old = $changes['old']) {
                            $schema[] = KeyValue::make('old')
                                ->afterStateHydrated(function (KeyValue $component) use ($old) {
                                    $component->state(ActivityResource::flattenArrayForKeyValue(formatCastedAttributes($old, $component->getRecord())));
                                })
                                ->label(__('activitylog::forms.fields.old.label'))
                                ->disabled();
                        }

                        if ($attributes = $changes['attributes']) {
                            $schema[] = KeyValue::make('attributes')
                                ->afterStateHydrated(function (KeyValue $component) use ($attributes) {
                                    $component->state(ActivityResource::flattenArrayForKeyValue(
                                        formatCastedAttributes($attributes, $component->getRecord())
                                    ));
                                })
                                ->label(__('activitylog::forms.fields.attributes.label'))
                                ->disabled();
                        }

                        return $schema;
                    }),
            ])
            ->columns(1);
    }
}
