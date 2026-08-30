<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\FeatureVariable;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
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

            $featuresOptions = $this->record->variables->map(fn(FeatureVariable $v) => ['feature' => $v->feature_id, 'variable' => $v->id]);
            // $this->record->refresh();
            if ($this->record->type === ProductType::VARIABLE) {
                $features = $this->record->features()->where('use_for_variants', true)->get()->pluck('feature_id')->toArray();
                $this->record->features = $featuresOptions->filter(fn($x) => !in_array($x['feature'], $features));
            } else {
                $this->record->features = $featuresOptions->toArray();
            }
            
            $this->fillForm();
        }

    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            /** @var Product $product */
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            $product->update($data);

            return $product->refresh();
        });
    }

    /**
     * Runs immediately after the main record has been saved
     */
    protected function afterSave(): void
    {
        /**
         * @var \App\Models\Product $product
         */
        $product = $this->record;
        
        if ($product->type === ProductType::VARIANT) {
            return;
        }

        $rawFeatures = $this->data['features'] ?? [];
        try {
            DB::beginTransaction();
            
            switch ($product->type) {
                case ProductType::SIMPLE:
                    $ids = [];

                    foreach ($rawFeatures as $state) {
                        $variableIds = [$state['variable']];
                        array_push($ids, ...$variableIds);
                    }

                    $product->variables()->sync($ids);
                    break;
                
                case ProductType::VARIABLE:
                    $features = $product->features()->where('use_for_variants', true)->with('variables')->get();
                    $staticFeatureIds = $features->pluck('feature_id')->toArray();
                    $staticVariables = $features->map(fn($x) => $x->variables->pluck('id'))->flatten()->unique()->toArray();
                    $ids = [];

                    foreach ($rawFeatures as $state) {
                        $variableIds = [$state['variable']];
                        if (! in_array($state['feature'], $staticFeatureIds)) {
                            array_push($ids, ...$variableIds);
                        }
                    }
                    if ($ids) {
                        $product->variables()->sync(array_unique(array_merge($staticVariables, $ids)));
                    }
                    break;
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
