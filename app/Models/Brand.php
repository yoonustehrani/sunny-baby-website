<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Traits\HasMedia;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasMedia;
    
    public $timestamps = false;
    protected $fillable = ['name', 'slug', 'image_id'];

    public function products()
    {
        return $this->hasMany(Product::class)->whereIn('type', [ProductType::SIMPLE, ProductType::VARIABLE]);
    }

    // public function image()
    // {
    //     return $this->belongsTo(Image::class);
    // }
}
