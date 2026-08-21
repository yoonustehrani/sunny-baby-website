<?php

namespace App\Models;

use App\Enums\ComparingOperatorType;
use App\Enums\DiscountRuleType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * @property DiscountRuleType $type
 */
class DiscountRule extends Model
{
    protected $fillable = ['type', 'operator', 'value'];
    public $timestamps = false;

    public function casts(): array
    {
        return [
            'type' => DiscountRuleType::class,
            'operator' => ComparingOperatorType::class
        ];
    }

    public function value(): Attribute
    {
        return new Attribute(
            get: fn() => unserialize($this->attributes['value']),
            set: fn($value) => serialize($value)
        );
    }
}
