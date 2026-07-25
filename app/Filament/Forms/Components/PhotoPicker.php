<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

class PhotoPicker extends Field
{
    protected string $view = 'filament.forms.components.photo-picker';

    // Optional custom option to handle single or multiple photos
    protected bool $isMultiple = false;

    public function multiple(bool $condition = true): static
    {
        $this->isMultiple = $condition;
        return $this;
    }

    public function isMultiple(): bool
    {
        return $this->isMultiple;
    }
}
