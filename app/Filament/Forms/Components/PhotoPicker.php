<?php

namespace App\Filament\Forms\Components;

use App\Models\Mediable;
use Exception;
use Filament\Forms\Components\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PhotoPicker extends Field
{
    protected string $view = 'filament.forms.components.photo-picker';

    protected bool $isMultiple = false;
    protected ?string $collection = null;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Do not save directly as a column on the main model, BUT enforce validation
        $this->dehydrated(false)
            ->validatedWhenNotDehydrated(true);

        // 2. Hydrate state from Mediable relationship on form load
        $this->afterStateHydrated(static function (PhotoPicker $component, ?Model $record): void {
            if (! $record) {
                return;
            }

            $relationName = $component->getName();
            if (! method_exists($record, $relationName)) {
                return;
            }

            $relation = $record->{$relationName}();


            switch (true) {
                case $relation instanceof MorphOne:
                    /** @var Mediable|null $mediable */
                    $mediable = $relation->with('file')->first();

                    if ($mediable && $mediable->file) {
                        $component->state([
                            'image' => $mediable->file->toArray(),
                            'alt'   => $mediable->alt ?? null,
                            'title' => $mediable->title ?? null,
                        ]);
                    }
                    break;
                
                case $relation instanceof MorphMany:
                    $query = $relation->with('file');
                    if ($component->getCollection()) {
                        $query->where('collection', $component->getCollection());
                    }

                    $mediables = $query->orderBy('order')->get();

                    if ($component->isMultiple()) {
                        $state = $mediables->map(fn ($mediable) => [
                            'image' => $mediable->file ? $mediable->file->toArray() : null,
                            'alt'   => $mediable->alt ?? null,
                            'title' => $mediable->title ?? null,
                        ])->filter(fn ($item) => ! empty($item['image']))->values()->toArray();

                        $component->state($state);
                    } else {
                        $mediable = $mediables->first();
                        if ($mediable && $mediable->file) {
                            $component->state([
                                'image' => $mediable->file->toArray(),
                                'alt'   => $mediable->alt ?? null,
                                'title' => $mediable->title ?? null,
                            ]);
                        }
                    }
                    break;
                
                default:
                    throwRelationshipTypeError($relationName, $record::class);
                    break;
            }
        });

        // 3. Save to Mediable model when form submits
        $this->saveRelationshipsUsing(static function (PhotoPicker $component, Model $record, $state): void {
            $relationName = $component->getName();
            if (! method_exists($record, $relationName)) {
                return;
            }

            $relation = fn() => $record->{$relationName}();

            $collection = $component->getCollection() ?? $relationName;

            switch (true) {
                case $relation() instanceof MorphOne:
                    $fileId = is_array($state) ? ($state['image']['id'] ?? null) : null;

                    if ($fileId) {
                        $relation()->updateOrCreate(
                            [
                                'file_id'    => $fileId,
                                'collection' => $collection,
                            ],
                            [
                                'title'      => $state['title'] ?? null,
                                'alt'        => $state['alt'] ?? null,
                                'order'      => 1,
                            ]
                        );
                    } else {
                        $relation()->delete();
                    }

                    break;

                case $relation() instanceof MorphMany:
                    if ($component->isMultiple() && is_array($state)) {
                        $validFileIds = collect($state)->pluck('image.id')->filter()->toArray();
                        
                        $relation()->whereNotIn('file_id', $validFileIds)->delete();

                        foreach (array_values($state) as $index => $item) {
                            $fileId = $item['image']['id'] ?? null;
                            if ($fileId) {
                                $relation()->updateOrCreate(
                                    [
                                        'file_id' => $fileId,
                                        'collection' => $collection
                                    ],
                                    [
                                        'title'      => $item['title'] ?? null,
                                        'alt'        => $item['alt'] ?? null,
                                        'order'      => $index + 1,
                                    ]
                                );
                            }
                        }
                    }
                    break;
                    
                default:
                    throwRelationshipTypeError($relationName, $record::class);
                    break;
            }
        });
    }

    /* --- Fluent API --- */

    public function multiple(bool $condition = true): static
    {
        $this->isMultiple = $condition;
        return $this;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple;
    }

    public function collection(?string $collection): static
    {
        $this->collection = $collection;
        return $this;
    }

    public function getCollection(): ?string
    {
        return $this->collection;
    }
}