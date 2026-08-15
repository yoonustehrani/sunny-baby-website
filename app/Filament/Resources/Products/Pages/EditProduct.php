<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\FeatureVariable;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Override;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;


    #[Override]
    public function mount(int|string $record): void
    {
        
        // $this->record = Product::with('variables')->findOrFail($record);
    
        // $this->fill($this->record->toArray());
        parent::mount($this->record);
        
        if ($this->record->type !== ProductType::VARIANT) {
            $this->record->load('variables');
            // $this->record->refresh();
            $this->record->features = $this->record->variables->map(fn(FeatureVariable $v) => ['feature' => $v->feature_id, 'variable' => $v->id])->toArray();
            
            $this->fillForm();
        }

    }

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
        $rawFeatures = $this->data['features'] ?? [];
        /**
         * @var \App\Models\Product $product
         */
        $product = $this->record;
        
        if ($product->type === ProductType::SIMPLE) {
            try {
                DB::beginTransaction();
                
                // if ($product->type === ProductType::VARIABLE) {
                //     foreach ($rawFeatures as $state) {
                //         $feature = $product->features()->firstOrCreate(
                //             ['feature_id' => $state['feature']],
                //             ['use_for_variants' => false]
                //         );
                //         if ($feature) {
                //             $ids = [$state['variable']];
                //             $feature->variables()->sync($ids);
                //         }
                //     }
                // }

                $ids = [];

                foreach ($rawFeatures as $state) {
                    $variableIds = [$state['variable']];
                    array_push($ids, ...$variableIds);
                }

                $product->variables()->sync($ids);

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }
    }
}
