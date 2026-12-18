<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\CreateProductWizardForm;
use App\Models\Feature;
use App\Models\FeatureVariable;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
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
            
            if ($product->type === ProductType::VARIABLE) {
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

                $featureMatrix = $product->variant_features->map(fn(ProductFeature $f) => $f->variables->pluck('id')->toArray())->toArray();
                $keys = array_map(fn($id) => array_map('strVal', $id), $featureMatrix);
                $keysCrossJoin = Arr::crossJoin(...$keys);
                
                $shared_keys = ['price', 'affiliate_price', 'discounted_price', 'low_stock_count', 'weight'];
                $shared_data = $product->only($shared_keys);
                $i = 1;
                foreach ($keysCrossJoin as $variableIds) {
                    $v = $product->variants()->save(new Product(
                        array_merge($shared_data, [
                            'type' => ProductType::VARIANT,
                            'sku' => $product->sku ? "{$product->sku}-{$i}" : null
                        ])
                    ));
                    $v->variables()->sync($variableIds);

                    $v->title = $product->title . ' - ' . $v->getVariantTitle();
                    $v->save();
                    $i++;
                }
                foreach ($shared_keys as $k) {
                    $product->{$k} = null;
                }
                $product->save();
            }

            $ids = [];

            if ($product->type === ProductType::VARIANT) {
                $ids = explode(',', $rawFeatures);
            } else {    
                foreach ($rawFeatures as $state) {
                    $variableIds = $state['use_for_variants'] ? $state['variables'] : [$state['variable']];
                    array_push($ids, ...$variableIds);
                }
            }

            $product->variables()->sync($ids);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
        Cache::forget('new-arrivals');
    }

    #[Override]
    public function form(Schema $schema): Schema
    {
        return CreateProductWizardForm::configure($schema);
    }
}
