<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Runs immediately after the main record has been saved
     */
    protected function afterSave(): void
    {
        $rawOptions = $this->data['attribute_options'] ?? [];

        $options = [];

        foreach ($rawOptions as $key => $value) {
            if ($value) {
                if (is_array($value)) {
                    foreach ($value as $v) {
                        $options[$v] = ['attribute_id' => $key];
                    }
                } else {
                    $options[$value] = ['attribute_id' => $key];
                }
            }
        }

        $this->record->attribute_options()->sync($options);
        
        // Example: Fire custom events or update cache
        // event(new AttributeOptionsUpdated($this->record));
    }
}
