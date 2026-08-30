<?php

namespace App\Filament\Forms\Components;

use App\Models\Media;
use Filament\Forms\Components\Field;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Support\Collection;

class MediaPicker extends Field
{
    protected string $view = 'filament.forms.components.media-picker';

    protected int $maxItems = 1;
    protected ?string $collection = null;

    // public Collection $files;

    public function setUp(): void
    {
        parent::setUp();

        $this->default(
            $this->maxItems == 1 ? null : []
        );

        // if (! isset($this->files)) {
        //     $this->files = collect([]);
        // }

        // if ($this->files->isEmpty()) {
            
        // }
    }

    #[ExposedLivewireMethod]
    public function toggle(int $mediaId)
    {
        if ($this->maxItems == 1) {
            if ($mediaId === $this->getState()) {
                $this->state(null);
            } else {
                $this->state($mediaId);
            }
            return;
        }
        if ($this->maxItems > count($this->getState())) {
            if (in_array($mediaId, $this->getState())) {
                $this->state(
                    array_filter($this->getState(), fn($id) => $id != $mediaId)
                );
                return;
            }
            $this->state(
                array_push($this->getState(), $mediaId)
            );
        }
    }

    public function getFiles()
    {
        return Media::query()->latest()->limit(12)->get();
        // return $this->files;
    }

    public function multiple(int $maxItems = 999): static
    {
        $this->maxItems = $maxItems;
        return $this;
    }

    public function single(): static
    {
        $this->maxItems = 1;
        return $this;
    }

    public function collection(string $name): static
    {
        $this->collection = $name;
        return $this;
    }

    public function getMaxItems(): int
    {
        return $this->maxItems;
    }

    public function getCollection(): ?string
    {
        return $this->collection;
    }
}
