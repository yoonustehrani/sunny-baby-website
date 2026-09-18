<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\FeatureVariable;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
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

            // $featuresOptions = $this->record->variables->map(fn(FeatureVariable $v) => ['feature' => $v->feature_id, 'variable' => $v->id]);
            $features = $this->record->features()
                ->with('variables')
                ->get()
                ->map(function(ProductFeature $f) {
                    $data = [
                        'feature' => $f->feature_id,
                        'use_for_variants' => $f->use_for_variants
                    ];
                    if ($f->use_for_variants) {
                        $data['variables'] = $f->variables->pluck('id')->toArray();
                    } else {
                        $data['variable'] = $f->variables->first()->getKey();
                    }
                    return $data;
                });
            $this->record->features = $features;
            // $this->record->refresh();
            // if ($this->record->type === ProductType::VARIABLE) {
                
            //     $this->record->features = $features;
            // } else {
            //     $this->record->features = $featuresOptions->toArray();
            // }
            
            $this->fillForm();
        }

    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ViewAction::make()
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
                    foreach ($rawFeatures as $state) {
                        $feature = $product->features()->firstOrCreate(
                            ['feature_id' => $state['feature']],
                            ['use_for_variants' => $state['use_for_variants']]
                        );
                        if ($feature) {
                            $ids = $state['use_for_variants'] ? $state['variables'] : [$state['variable']];
                            $feature->variables()->sync($ids);
                        }
                    }
                    // dd($rawFeatures);
                    // $features = $product->features()->where('use_for_variants', true)->with('variables')->get();
                    // $staticFeatureIds = $features->pluck('feature_id')->toArray();
                    // $staticVariables = $features->map(fn($x) => $x->variables->pluck('id'))->flatten()->unique()->toArray();
                    // $ids = [];

                    // foreach ($rawFeatures as $state) {
                    //     $variableIds = $state['use_for_variants'] ? $state['variables'] : [$state['variable']];
                    //     // if (! in_array($state['feature'], $staticFeatureIds)) {
                    //         array_push($ids, ...$variableIds);
                    //     // }
                    // }
                    // // dd(array_unique($ids));
                    // if ($ids) {
                    //     $product->variables()->sync($ids);
                    // }
                    break;
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
