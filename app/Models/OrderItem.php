<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'quantity', 'unit_price', 'unit_discount', 'is_paid_for'];

    public static function prepare(Product $product, int $quantity): array
    {
        if ($quantity < 1) {
            throw new Exception('Quantity must be over 0');
        }
        return [
            'product_id' => $product->getKey(),
            'quantity' => $quantity,
            'unit_price' => $product->price,
            'unit_discount' => $product->discount_amount,
        ];
    }

    #[Scope]
    protected function scopeUnpaid(Builder $query)
    {
        $query->where('is_paid_for', false);
    }

    #[Scope]
    protected function scopePaid(Builder $query)
    {
        $query->where('is_paid_for', true);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getTotalAttribute(): int
    {
        return ($this->unit_price - $this->unit_discount) * $this->quantity;
    }
}
