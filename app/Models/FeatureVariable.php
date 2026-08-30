<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

class FeatureVariable extends Model
{
    protected $fillable = ['content', 'label'];

    public $timestamps = false;

    #[Override]
    protected static function booted()
    {
        self::saving(function(FeatureVariable $model) {
            $model->content_hash = trim(sha1($model->content));
        });
    }

    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_variables', 'feature_variable_id', 'product_id');
    }
}
