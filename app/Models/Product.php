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
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[ObservedBy(ProductObserver::class)]
class Product extends Model implements HasAttributeKeyLabels
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, DiscountMethods, Searchable, HasUniqueSlug, HasMedia, LogsActivity, SoftDeletes;

    protected $fillable = ['is_active', 'reviews_allowed', 'parent_id', 'title', 'sku', 'slug', 'description', 'stock', 'low_stock_count', 'weight', 'type', 'imported_id', 'price', 'discounted_price'];

    #[Override]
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

    // public function getTitleAttribute()
    // {
    //     if ($this->type == ProductType::VARIANT) {
    //         return $this->attributes['title'] ?: $this->parent->title  . ' - ' . $this->getVariantTitleAttribute();
    //     }
    //     return $this->attributes['title'];
    // }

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

    // public function discount()
    // {
    //     return $this->belongsTo(Discount::class)->forProduct()->active()->unexpired();
    // }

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

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Product, $this>
     */
    public function variants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Product::class, 'parent_id')->whereType(ProductType::VARIANT);
    }

    // public function variables()
    // {
    //     return $this->belongsToMany(Variable::class, 'product_variant_attribute')->withPivot(['variable_value_id']);
    // }

    public function featured_products()
    {
        return $this->belongsToMany(Product::class, 'featured_products', 'product_id', 'featured_id');
    }

    // public function attributes()
    // {
    //     return $this->belongsToMany(Attribute::class, table: 'attribute_option_product')->using(AttributeOptionProduct::class)->withPivot(['product_id', 'attribute_id', 'attribute_option_id']);
    // }

    // public function 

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
        });
    }

    #[Scope]
    protected function scopeNotVariants(Builder $query): void
    {
        $query->where('type', '<>', ProductType::VARIANT);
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
        return $query->with('brand', 'attribute_options.attribute', 'categories');
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        return ! $this->isVariant() && $this->is_active;
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $array = $this->toArray();
        
        $array['brand'] = $this->brand?->name;
        $array['categories'] = $this->categories->pluck('name')->implode(',');
        $array['attributes'] = $this->attribute_options->groupBy('attribute.label')->map(fn($options) => $options->map(fn($x) => $x->label)->implode(','))->toArray();
        
        // ->keyBy('attribute');
        // ->map(fn($x) => $x->label)->toArray()
        // ->toArray();

        return \Illuminate\Support\Arr::dot(Arr::except($array, ['updated_at', 'stock', 'reserved', 'price', 'type', 'affiliate_price', 'affiliate_commission_percent', 'weight', 'brand_id', '']));
 
        // return $array;
    }
}
