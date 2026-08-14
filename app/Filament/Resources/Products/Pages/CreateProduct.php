<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\CreateProductWizardForm;
use App\Models\ProductFeature;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Override;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Runs immediately after the main record has been saved
     */
    protected function afterCreate(): void
    {
        $rawFeatures = $this->data['features'] ?? [];
        /**
         * @var \App\Models\Product $product
         */
        $product = $this->record;
        try {
            DB::beginTransaction();
            foreach ($rawFeatures as $state) {
                $feature = $product->features()->save(
                    new ProductFeature([
                        'feature_id' => $state['feature'],
                        'use_for_variants' => $state['use_for_variants']
                    ])
                );
                if ($feature) {
                    $ids = $state['use_for_variants'] ? $state['variables'] : [$state['variable']];
                    $feature->variables()->sync($ids);
                }
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    #[Override]
    public function form(Schema $schema): Schema
    {
        return CreateProductWizardForm::configure($schema);
    }
}
