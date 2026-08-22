<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\HasAttributeKeyLabels;
use App\Services\OrderService;
use App\Traits\HasUniqueTrackingCode;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Order extends Model implements HasAttributeKeyLabels
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory, SoftDeletes, HasUniqueTrackingCode, LogsActivity;

    protected $fillable = ['subtotal', 'total_discount', 'total', 'total_weight', 'shipping_total', 'status', 'mutable_until', 'type', 'notes'];
    protected $appends = ['is_mutable'];

    #[Override]
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['updated_at'])->logOnlyDirty();
    }

    public function getAttributeKeyLabels(): array
    {
        return [
            'status' => 'وضعیت'
        ];
    }

    public static function booted()
    {
        self::creating(function(Model $order) {
            if (! $order->status) {
                $order->status = OrderStatus::PENDING;
            }
        });
        self::updated(function(Model $order) {
            if ($order->status === OrderStatus::CANCELLED && $order->getOriginal('status') !== OrderStatus::CANCELLED) {
                DB::transaction(function() use($order) {
                    $items = $order->items()->unpaid()->get();
                    $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
                    activity_log_causer_block($order, function() use($products, $items) {
                        foreach ($items as $item) {
                            $product = $products->firstWhere('id', $item->product_id);
                            $product->decrement('reserved', $item->quantity);
                        }
                    });
                }, 3);
            }
            if (in_array($order->status, [OrderStatus::PROCESSING, OrderStatus::SUSPENDED]) && in_array($order->getOriginal('status'), [OrderStatus::PENDING, OrderStatus::AWAITING_PAYMENT_CONFIRMATION])) {
                DB::transaction(function() use($order) {
                    $items = $order->items()->unpaid()->get();
                    $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
                    activity_log_causer_block($order, function() use($products, $items) {
                        foreach ($items as $item) {
                            $product = $products->firstWhere('id', $item->product_id);
                            $product->decrement('reserved', $item->quantity);
                            $product->decrement('stock', $item->quantity);
                            $item->update([
                                'is_paid_for' => true
                            ]);
                        }
                    });
                }, 3);
            }
        });
        // self::deleted(function(Model $order) {
        //     $order->transactions()->delete();
        // });
    }

    public function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'mutable_until' => 'datetime',
            'type' => OrderType::class
        ];
    }

    public function transactions()
    {
        return $this->morphMany(Transaction::class, 'payable');
    }

    public function getIsPendingAttribute(): bool
    {
        return $this->status === OrderStatus::PENDING;
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipment()
    {
        return $this->hasOne(Shipment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sms_reminder_log()
    {
        return $this->morphOne(SmsReminderLog::class, 'remindable');
    }

    public function discounts()
    {
        return $this->belongsToMany(Discount::class, 'discount_order');
    }

    public function getIsMutableAttribute(): bool
    {
        return !is_null($this->mutable_until) && $this->mutable_until->gt(now());
    }

    #[Scope]
    public function mutable(Builder $builder)
    {
        $builder->whereNotNull('mutable_until')->where('mutable_until', '>', now());
    }

    #[Scope]
    public function suspended(Builder $builder)
    {
        $builder->where('status', OrderStatus::SUSPENDED);
    }
}
