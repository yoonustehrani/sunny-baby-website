<?php

namespace App\Services\Payment\Gateways;

use App\Livewire\CardPaymentForm;
use App\Models\Setting;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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
        Route::middleware(['web'])->group(function() {
            Route::get('/transactions/{transaction}/card/pay', CardPaymentForm::class)->name('payment.gateways.card-payment.create');
        });
    }

    protected function getConfig(): ?array
    {
        return Setting::getConfig('card_payment_gateway');
    }

    public function isActive(): bool
    {
        return $this->getConfig()['enabled'] ?? false;
    }

    public function getTransactionUrl(): string
    {
        return route('payment.gateways.card-payment.create', ['transaction' => $this->transaction->id]);
    }

    public function validateTransaction(): bool
    {
        if (Auth::user()->isAdmin() && Gate::allows('update', $this->transaction)) {
            $this->transaction->markAsPaid();
            return true;
        }
        return false;
    }

    public function getCardPan(): ?string
    {
        return '';
    }

    public function getBankReference(): ?string
    {
        return '';
    }
}