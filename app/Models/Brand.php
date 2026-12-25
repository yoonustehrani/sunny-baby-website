<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Traits\HasMedia;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasMedia, HasUniqueSlug, SoftDeletes;
    
    public $timestamps = false;
    protected $fillable = ['name'];

    public static function booted()
    {
        static::saving(function(Brand $brand) {
            if (! $brand->slug) {
                $brand->slug = str_replace(' ', '-', $brand->name);
            }
        });
    }

    public function products()
    {
        return $this->hasMany(Product::class)->whereIn('type', [ProductType::SIMPLE, ProductType::VARIABLE]);
    }

    public function logo()
    {
        return $this->mediumCollection('logo');
    }
}
