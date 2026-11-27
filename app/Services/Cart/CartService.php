<?php

namespace App\Services\Cart;

use App\Enums\ProductType;
use App\Exceptions\ProductStockUnavailable;
use App\Models\Product;
use App\Services\Cart\CartItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;

class CartService
{
    public Collection $items;
    public array $meta;

    /** @var Collection<int, array{product: Product, quantity: int}>|null */
    protected ?Collection $hydratedCache = null;

    public function __construct(
        protected string $sessionKey,
        protected bool $isAffiliate = false
    ) {
        $cart = Session::get($this->sessionKey, []);

        $this->items = collect($cart['items'] ?? [])
            ->mapWithKeys(fn ($qty, $id) => [(int) $id => (int) $qty])
            ->filter(fn (int $qty) => $qty > 0);

        $this->meta = is_array($cart['meta'] ?? null) ? $cart['meta'] : [];
    }

    public static function forContext(bool $isAffiliate = false): static
    {
        return new static(
            sessionKey: $isAffiliate ? 'affiliate-cart' : 'user-cart',
            isAffiliate: $isAffiliate
        );
    }

    public function getItems(): Collection
    {
        return $this->items;
    }

    /**
     * @return Collection<int, CartItem>
     */
    public function all(bool $fresh = false): Collection
    {
        if ($this->items->isEmpty()) {
            return collect();
        }

        if (! $fresh && $this->hydratedCache !== null) {
            return $this->hydratedCache;
        }

        $products = Product::query()
            ->with(['variables.feature', 'cover_image.file', 'cover_images.file', 'parent'])
            ->whereIn('id', $this->items->keys()->all())
            ->get()
            ->keyBy(fn (Product $product) => (int) $product->id);

        $this->hydratedCache = $this->items
            ->filter(fn (int $quantity, int $productId) => $products->has($productId))
            ->map(function (int $quantity, int $productId) use ($products) {
                /** @var Product $product */
                $product = $products->get($productId);

                return new CartItem(
                    product: $product,
                    quantity: $quantity,
                );
            });

        return $this->hydratedCache;
    }

    public function getProductQuantity(int|string $productId): int
    {
        return (int) ($this->items->get((int) $productId) ?? 0);
    }

    public function has(int|string $productId): bool
    {
        return $this->items->has((int) $productId);
    }

    public function update(int|string $productId, int $quantity): self
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Cart quantity cannot be negative.');
        }

        $id = (int) $productId;

        if ($quantity === 0) {
            return $this->remove($id);
        }

        /** @var Product $product */
        $product = Product::query()
            ->where('type', '!=', ProductType::VARIABLE)
            ->findOrFail($id);

        if ($product->available_stock < $quantity) {
            throw new ProductStockUnavailable($product);
        }

        $this->items->put($id, $quantity);

        return $this->persist();
    }

    public function add(int|string $productId, int $quantity = 1): self
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Added quantity must be greater than zero.');
        }

        return $this->update($productId, $this->getProductQuantity($productId) + $quantity);
    }

    public function sub(int|string $productId, int $quantity = 1): self
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Subtracted quantity must be greater than zero.');
        }

        $nextQuantity = max(0, $this->getProductQuantity($productId) - $quantity);

        return $this->update($productId, $nextQuantity);
    }

    public function remove(int|string $productId): self
    {
        $this->items->pull((int) $productId);

        return $this->persist();
    }

    public function clear(): self
    {
        $this->items = collect();
        $this->meta = [];
        $this->hydratedCache = null;
        Session::remove($this->sessionKey);

        return $this;
    }

    public function getTotalWeight(): float|int
    {
        return $this->all()->sum(fn (CartItem $item) => $item->weight());
    }

    /**
     * @return array{subtotal: float|int, total_discount: float|int, total: float|int}
     */
    public function sums(): array
    {
        $items = $this->all();

        $subtotal = $items->sum(
            fn (CartItem $item) => $item->subtotal($this->isAffiliate)
        );

        $totalDiscount = $this->isAffiliate
            ? 0
            : $items->sum(fn (CartItem $item) => $item->discountTotal(false));

        $total = max(0, $subtotal - $totalDiscount);

        return [
            'subtotal' => $subtotal,
            'total_discount' => $totalDiscount,
            'total' => $total,
        ];
    }

    public function count(): int
    {
        return (int) $this->items->sum();
    }

    public function setMeta(string $key, mixed $value): self
    {
        $this->meta[$key] = $value;

        return $this->persist();
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        return data_get($this->meta, $key, $default);
    }

    public function isAffiliate(): bool
    {
        return $this->isAffiliate;
    }

    public function toArray(): array
    {
        return [
            'items' => $this->items->toArray(),
            'meta' => $this->meta,
        ];
    }

    protected function persist(): self
    {
        $this->hydratedCache = null;
        Session::put($this->sessionKey, $this->toArray());

        return $this;
    }
}