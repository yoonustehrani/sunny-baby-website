<?php

namespace App\Services\Payment\Gateways;

use App\Livewire\CardPaymentForm;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Override;

class CardPaymentGateway extends PaymentGateway
{
    public string $name = 'کارت به کارت';
    protected string $description = 'پرداخت از طریق واریز وجه نقد با کارت';
    public string $logo_url = 'images/logo/shetab-logo.png'; 

    #[Override]
    public static function boot(): void
    {
        Route::middleware(['web', 'auth'])->group(function() {
            Route::get('/transactions/{transaction}/card/pay', CardPaymentForm::class)->name('payment.gateways.card-payment.create');
        });
    }

    public function isActive(): bool
    {
        return true;
    }

    public function getTransactionUrl(): string
    {
        return route('payment.gateways.card-payment.create', ['transaction' => $this->transaction->id]);
    }

    public function validateTransaction(): bool
    {
        if (Auth::user()->isAdmin()) {
            $this->transaction->markAsPaid();
            return true;
        }
        return false;
    }

    public function getCardPan(): ?string
    {
        return $this->transaction?->meta?->trx?->{"Card PAN"};
    }

    public function getBankReference(): ?string
    {
        return (string) $this->transaction?->meta?->trx?->{"Reference ID"};
    }
}