<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Traits\HasMedia;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class Brand extends Model
{
    use HasMedia, HasUniqueSlug, SoftDeletes;
    
    public $timestamps = false;
    protected $fillable = ['name'];

    public function shouldHaveSlug(): bool
    {
        return true;
    }

    public function getTitleForSlug(): string
    {
        return $this->name;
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
