<?php

namespace App\Livewire;

use App\Facades\Swal;
use App\Models\Product;
use App\Traits\LivewireAlerts;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Component;

class AdvancedAddToCartSection extends Component
{
    use LivewireAlerts;

    public Product $product;
    public array $productImage;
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
            $this->product->features()->forVariants()->pluck('feature_id')->values()->each(function($id) use(&$keys) {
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
            $selectedOptions = array_map('intVal', $this->selectedOptions);
            foreach ($selectedOptions as $attrId => $optionId) {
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
            cart()->add($productId, $this->n);
            $this->dispatch('cart-updated');
            $this->dispatch('cart-updated-product.'. $productId);
            $this->alert(Swal::success(__("Added to cart")));
            $this->n = 1;
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }
}
