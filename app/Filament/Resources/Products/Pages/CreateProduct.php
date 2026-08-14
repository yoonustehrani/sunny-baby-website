<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\CreateProductWizardForm;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Override;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Runs immediately after the main record has been saved
     */
    protected function afterCreate(): void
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
    }

    #[Override]
    public function form(Schema $schema): Schema
    {
        return CreateProductWizardForm::configure($schema);
    }
}
