<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Facades\Payment;
use App\Services\Payment\PaymentGateway;
use App\Services\PaymentService;
use App\Traits\HasMetaProperty;
use App\Traits\HasUniqueTrackingCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Transaction extends Model
{
    use HasMetaProperty, HasUniqueTrackingCode;

    protected $fillable = ['method', 'payable', 'status', 'amount', 'paid_at'];

    public function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'status' => TransactionStatus::class
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payable()
    {
        return $this->morphTo();
    }

    public function getMethod(): PaymentGateway
    {
        return Payment::getGateway($this->method)->setTransaction($this);
    }

    public function markAsPaid()
    {
        if ($this->status == TransactionStatus::PAID) {
            return;
        }
        try {
            DB::beginTransaction();
            $this->status = TransactionStatus::PAID;
            if (! $this->paid_at) {
                $this->paid_at = now();
            }
            $this->save();
            $this->user->changeCredit($this->amount, $this);
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function markAsCancelled(string $reason)
    {
        $this->addToMeta('reason', $reason);
        $this->status = TransactionStatus::ERROR;
        $this->save();
    }

    public function getGateWay()
    {
        return get_payment_gateway($this->method, $this);
    }
}
