<?php

namespace App\Livewire;

use App\Facades\Cart;
use App\Models\Product;
use App\Models\ProductFeature;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Validate;
use Livewire\Component;

class AdvancedAddToCartSection extends Component
{
    public Product $product;
    public ?Product $variant = null;
    public SupportCollection $variableAttributes;
    public array $selectedOptions;
    public array $enabled_variables;

    // #[Validate('required|integer|min:1')]
    public int $n = 1;

    public function mount()
    {
        if ($this->product->isVariable()) {
            $keys = [];
            $this->product->features->pluck('feature_id')->values()->each(function($id) use(&$keys) {
                $keys[$id] = null;
            });
            $this->selectedOptions = $keys;
            $this->enabled_variables = $this->getPossibleVariables();
        }
    }

    public function updatedVariant()
    {
        $this->n = 1;
    }

    public function updatedSelectedOptions()
    {
        $variant = $this->product->variants->first(function ($variant) {
            $variantOptions = $variant->variables->pluck('id', 'feature_id')->toArray();

            foreach ($this->selectedOptions as $attrId => $optionId) {
                if (!isset($variantOptions[$attrId]) || $variantOptions[$attrId] != $optionId) {
                    return false;
                }
            }
            return true;
        });
        if ($variant) {
            $variant->refresh();
        }
        $this->variant = $variant;
    }

    public function decrement()
    {
        if ($this->n < 1) return;
        $this->n--;
    }

    public function increment()
    {
        if ($this->n == $this->product->available_stock) return;
        $this->n++;
    }

    public function render()
    {
        return view('livewire.advanced-add-to-cart-section', [
            'features' => $this->product->isVariable() ? $this->product->variant_features : collect([]),
        ]);
    }

    public function setOptionAsNull($attr_id)
    {
        $this->selectedOptions[$attr_id] = null;
        $this->updatedSelectedOptions();
    }

    protected function getVariableAttributes()
    {
        return $this->product->variant_features()->get();
    }

    protected function getPossibleVariables()
    {
        return $this->product->variants->map(fn(Product $p) => $p->variables->pluck('id'))->flatten()->unique()->toArray();
    }

    public function addToCart(string|int $productId)
    {
        try {
            Cart::add($productId, $this->n);
            $this->dispatch('cart-updated');
            $this->dispatch('cart-updated-product.'. $productId);
            $this->dispatch('alert', type: 'success', message: __("Added to cart"));
            $this->n = 1;
        } catch (\Throwable $th) {
            //throw $th;
        }
    }
}
