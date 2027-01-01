<?php

namespace App\Models;

use Override;
use App\Enums\ProductType;
use App\HasAttributeKeyLabels;
use App\Observers\ProductObserver;
use App\Traits\DiscountMethods;
use App\Traits\HasMedia;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[ObservedBy(ProductObserver::class)]
class Product extends Model implements HasAttributeKeyLabels
{
    use DiscountMethods, Searchable, HasUniqueSlug, HasActivity, HasMedia, LogsActivity, SoftDeletes;

    public static $newArrivalsKey = 'products:new-arrivals-collection';

    public function shouldHaveSlug(): bool
    {
        return $this->type !== ProductType::VARIANT;
    }

    public function getTitleForSlug(): string
    {
        return $this->title;
    }

    #[Override]
    public function getFillable()
    {
        return [
            'is_active',
            'reviews_allowed',
            'parent_id',
            'title',
            'sku',
            'slug',
            'description',
            'stock',
            'low_stock_count',
            'weight',
            'type',
            'imported_id',
            'price',
            'discounted_price',
            'affiliate_price',
            'brand_id'
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['updated_at'])->logOnlyDirty();
    }

    public function casts(): array
    {
        return [
            'type' => ProductType::class
        ];
    }

    #[Override]
    public function getAttributeKeyLabels(): array
    {
        return [
            'id' => 'شناسه',
            'parent_id' => 'شناسه محصول مادر',
            'brand_id' => 'شناسه برند',
            'type' => 'نوع محصول',
            'sku' => 'کد محصول',
            'title' => 'عنوان',
            'slug' => 'شناسه یکتا url',
            'description' => 'توضیحات',
            'price' => __('Price'),
            'discounted_price' => __('Discounted price'),
            'affiliate_price' => __('Affiliate price'),
            'weight' => 'وزن',
            'reviews_allowed' => 'مجوز کامنت',
            'imported_id' => 'شناسه درون‌ریزی',
            'is_active' => 'مجوز نمایش',
            'deleted_at' => 'تاریخ حذف',
            'created_at' => 'تاریخ ایجاد',
            'reserved' => 'موجودی رزرو شده',
            'stock' => __('Stock'),
            'low_stock_count' => 'حداقل موجودی'
        ];
    }

    public function features()
    {
        return $this->hasMany(ProductFeature::class);
    }

    public function variant_features()
    {
        return $this->features()->forVariants();
    }

    public function variables()
    {
        return $this->belongsToMany(FeatureVariable::class, 'product_variables', 'product_id', 'feature_variable_id');
    }

    public function getRealPriceAttribute(): int
    {
        return $this->is_discounted ? $this->discounted_price : $this->price;
    }

    public function getPriceLabelAttribute()
    {
        $price = $this->price;
        if ($this->type === ProductType::VARIABLE) {
            $prices = $this->variants->pluck('price')->unique()->sort();
            if ($prices->count() > 1) {
                return number_format($prices->first()) . " - " . format_price($prices->last());
            }
            $price = $prices->first();
        }
        if (! $price) {
            return '';
        }
        return format_price($price);
    }

    public function parent()
    {
        return $this->belongsTo(Product::class, 'parent_id')->whereType(ProductType::VARIABLE);
    }

    public function sub_products()
    {
        return $this->hasMany(Product::class, 'parent_id')->whereType(ProductType::VARIANT);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function cover_images()
    {
        return $this->mediaCollection('cover-images');
    }

    public function cover_image()
    {
        return $this->mediumCollection('cover-image');
    }

    public function gallery()
    {
        return $this->mediaCollection('gallery');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function descriptors()
    {
        return $this->hasMany(ProductDescriptor::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Product, $this>
     */
    public function variants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Product::class, 'parent_id')->whereType(ProductType::VARIANT);
    }

    public function featured_products()
    {
        return $this->belongsToMany(Product::class, 'featured_products', 'product_id', 'featured_id');
    }

    #[Scope]
    protected function onlyVariable(Builder $query): void
    {
        $query->where('type', ProductType::VARIABLE);
    }

    #[Scope]
    protected function scopeForShopList(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $type = $q->qualifyColumn('type');
            $q->where($type, ProductType::SIMPLE)->orWhere(function (Builder $q2) use($type) {
                $q2->where($type, ProductType::VARIABLE)->whereHas('variants');
            });
        })->active();
    }

    #[Scope]
    protected function active(Builder $builder): void
    {
        $builder->where($builder->qualifyColumn('is_active'), true);
    }

    #[Scope]
    protected function scopeNotVariants(Builder $query): void
    {
        $query->where($query->qualifyColumn('type'), '<>', ProductType::VARIANT);
    }

    #[Scope]
    public function scopeOfBrand(Builder $query, int $brandId): void
    {
        $query->where($this->qualifyColumn('brand_id'), $brandId);
    }
    

    public function isVariable(): bool
    {
        return $this->type == ProductType::VARIABLE;
    }

    public function isVariant(): bool
    {
        return $this->type == ProductType::VARIANT;
    }

    public function getVariantTitle(): string
    {
        return $this->variables->map(fn(FeatureVariable $x) => $x->label)->implode(' / ');
    }

    public function getVariantTitleAttribute(): string
    {
        return $this->parent->title . ' - ' . $this->getVariantTitle();
    }

    public function getAvailableStockAttribute(): int
    {
        return $this->stock - $this->reserved;
    }

    // TODO replace with real_price
    public function getUnitPriceAttribute(): int
    {
        return $this->is_discounted ? $this->discounted_price : $this->price;
    }

    /**
     * Modify the query used to retrieve models when making all of the models searchable.
     */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->with('brand', 'variables.feature', 'categories');
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        return ! $this->isVariant() && $this->is_active;
    }

    public function order_items()
    {
        return $this->hasMany(OrderItem::class);
    }

    #[Scope]
    protected function scopeAvailableInStock(Builder $query)
    {
        $query->where(function(Builder $builder) {
            $builder->where($builder->qualifyColumn('stock'), '>', 0)
                ->where($builder->qualifyColumn('stock'), '>', $builder->qualifyColumn('reserved'));
        });
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $array = $this->toArray();
        
        $this->load(['brand', 'features' => fn($q) => $q->with('feature', 'variables'), 'categories']);

        
        $array['brand'] = $this->brand?->name;
        $array['categories'] = $this->categories->pluck('name')->implode(',');
        $array['features'] =  $this->features->groupBy('feature.label')->map(
            fn($features) => $features->flatMap(fn($feature) => $feature->variables->pluck('label'))->implode(',')
        )->toArray(); 

        return \Illuminate\Support\Arr::dot(Arr::only($array, [
            'id', 'sku', 'updated_at', 'title', 'description', 'slug', 'brand', 'categories', 'features'
        ]));
    }

    public static function getLatest(): Collection
    {
        return Cache::rememberForever(
            self::$newArrivalsKey,
            fn() => Product::forShopList()->with('variants', 'cover_images')->take(12)->latest()->get()
        );
    }
}
