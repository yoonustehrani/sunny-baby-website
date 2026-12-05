<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\HasAttributeKeyLabels;
use App\Observers\OrderObserver;
use App\Services\OrderService;
use App\Traits\HasUniqueTrackingCode;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Override;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[ObservedBy(OrderObserver::class)]
class Order extends Model implements HasAttributeKeyLabels
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory, SoftDeletes, HasUniqueTrackingCode, LogsActivity, HasActivity;

    protected $fillable = ['subtotal', 'total_discount', 'total', 'total_weight', 'shipping_total', 'status', 'mutable_until', 'type', 'notes'];
    protected $appends = ['is_mutable'];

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
        return $this->belongsToMany(Discount::class, 'discount_order')->withPivot(['total', 'user_id', 'created_at']);
    }

    public function getIsMutableAttribute(): bool
    {
        return !is_null($this->mutable_until) && $this->mutable_until->gt(now());
    }

    public function getRemainedTotalAttribute()
    {
        return $this->total - $this->total_paid;
    }

    public function isPayable()
    {
        return $this->status === OrderStatus::PENDING;
    }

    #[Scope]
    protected function mutable(Builder $builder)
    {
        $builder->whereNotNull('mutable_until')->where('mutable_until', '>', now());
    }

    #[Scope]
    protected function suspended(Builder $builder)
    {
        $builder->where('status', OrderStatus::SUSPENDED);
    }

    #[Scope]
    protected function paid(Builder $q)
    {
        $q->whereRaw($q->qualifyColumn('total_paid') . ' = ' . $q->qualifyColumn('total'));
    }
}
