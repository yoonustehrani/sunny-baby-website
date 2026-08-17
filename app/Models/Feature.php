<?php

namespace App\Models;

use App\Enums\OptionContentType;
use Illuminate\Database\Eloquent\Model;
use Override;

class Feature extends Model
{
    protected $fillable = ['label', 'option_content_type', 'can_be_filtered'];

    public $timestamps = false;

    #[Override]
    protected function casts()
    {
        return [
            'option_content_type' => OptionContentType::class
        ];
    }

    public function isColor()
    {
        return $this->option_content_type === OptionContentType::COLOR;
    }

    public function variables()
    {
        return $this->hasMany(FeatureVariable::class);
    }
}
