<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ProductFeature extends Model
{
    protected $fillable = ['use_for_variants', 'feature_id'];

    public $timestamps = false;

    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }

    public function variables()
    {
        return $this->belongsToMany(FeatureVariable::class, 'product_feature_variables', 'product_feature_id', 'feature_variable_id');
    }

    #[Scope]
    protected function scopeForVariants(Builder $query)
    {
        $query->where('use_for_variants', true);
    }
}
