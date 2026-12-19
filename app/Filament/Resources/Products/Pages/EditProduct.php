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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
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
                    $product->features()->whereNotIn('feature_id', array_map(fn($x) => $x['feature'], $rawFeatures))->delete();
                    $productVariableIds = [];
                    foreach ($rawFeatures as $state) {
                        $feature = $product->features()->firstOrCreate(
                            ['feature_id' => $state['feature']],
                            ['use_for_variants' => $state['use_for_variants']]
                        );
                        if ($feature) {
                            $ids = $state['use_for_variants'] ? $state['variables'] : [$state['variable']];
                            $feature->variables()->sync($ids);
                            array_push($productVariableIds, ...$ids);
                        }
                    }

                    $product->variables()->sync($productVariableIds);

                    $featureMatrix = $product->variant_features->map(fn(ProductFeature $f) => $f->variables->pluck('id')->toArray())->toArray();
                    $keys = array_map(fn($id) => array_map('strVal', $id), $featureMatrix);

                    if (empty($keys)) {
                        $product->variants()->delete();
                        DB::commit();
                        return;
                    }

                    sort($keys);
                    $keysCrossJoin = Arr::crossJoin(...$keys);

                    $prevVariants = $product->variants()->with('variables')->get();

                    // different matrix level
                    if (count($keysCrossJoin[0]) !== $prevVariants->first()?->variables->count()) {
                        $product->variants()->delete();

                        // create new variants
                        foreach ($keysCrossJoin as $variableIds) {
                            $v = $product->variants()->save(new Product([
                                'type' => ProductType::VARIANT,
                            ]));

                            $v->variables()->sync($variableIds);

                            $v->title = $product->title . ' - ' . $v->getVariantTitle();
                            
                            $v->save();
                        }
                    } else {
                        $toBeRemoved = $prevVariants->filter(function(Product $p) use($keysCrossJoin) {
                            $indexArray = $p->variables->pluck('id')->sort()->map('strVal')->toArray();
                            return !in_array($indexArray, $keysCrossJoin, true);
                        });
                        
                        foreach ($toBeRemoved as $x) {
                            $x->delete();
                        }

                        $inDBIndexes = $prevVariants->map(fn(Product $p) => $p->variables->pluck('id')->sort()->map('strVal')->toArray())->toArray();

                        // to be added
                        foreach ($keysCrossJoin as $variableIds) {
                            if (!in_array($variableIds, $inDBIndexes)) {
                                $v = $product->variants()->save(new Product([
                                    'type' => ProductType::VARIANT,
                                ]));

                                $v->variables()->sync($variableIds);

                                $v->title = $product->title . ' - ' . $v->getVariantTitle();
                                
                                $v->save();
                            }
                        }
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
