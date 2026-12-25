<?php

namespace App\Models;

use App\Enums\DiscountBasis;
use App\Enums\DiscountMethod;
use App\Enums\DiscountTargetType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute as CastsAttribute;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Override;

class Discount extends Model
{
    /** @use HasFactory<\Database\Factories\DiscountFactory> */
    use HasFactory, SoftDeletes;

    #[Override]
    public function getFillable()
    {
        return [
            'auto_apply',
            'exclude_discounted_items',
            'basis',
            'name',
            'code',
            'method',
            'target',
            'value',
            'max_discount_amount',
            'is_active',
            'is_exclusive',
            'activates_at',
            'expires_at',
            'max_usage',
            'max_user_usage',
            'available_to_affiliate'
        ];
    }

    public function casts(): array
    {
        return [
            'method' => DiscountMethod::class,
            'target' => DiscountTargetType::class,
            'expires_at' => 'datetime',
            'basis' => DiscountBasis::class
        ];
    }

    public function usages()
    {
        return $this->belongsToMany(Order::class, 'discount_order');
    }

    public function rules()
    {
        return $this->hasMany(DiscountRule::class);
    }

    // public function getIsApplicableAttribute(): bool
    // {
        
    //     return true;
    // }

    #[Scope]
    protected function scopeUnexpired(Builder $query)
    {
        $query->where(function(Builder $q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    #[Scope]
    protected function scopeActive(Builder $query)
    {
        $query->where('is_active', true)->orWhere(function (Builder $q) {
            $q->whereNull('activates_at')->orWhere('activates_at', '<=', now());
        });
    }

    public function hasFreeShipping()
    {
        return $this->target === DiscountTargetType::SHIPPING && $this->value === 100 && $this->method === DiscountMethod::PERCENTAGE;
    }

    public function getValueLabelAttribute(): string
    {
        if ($this->method === DiscountMethod::PERCENTAGE) {
            return $this->value . '%';
        }
        return format_price($this->value);
    }

    // #[Scope]
    // public function forProduct(Builder $query)
    // {
    //     $query->where('target', DiscountTargetType::PRODUCT);
    // }
}
