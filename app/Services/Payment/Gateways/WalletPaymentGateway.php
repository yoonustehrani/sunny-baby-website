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

class WalletPaymentGateway extends PaymentGateway
{
    public string $name = 'کیف پول سانی‌ بی‌بی';
    public string $description = 'از محل اعتبار کیف پول شما نزد ما';
    public string $logo_url = 'images/logo/shetab-logo.png'; 

    protected function getConfig(): ?array
    {
        return [];
    }

    public function isActive(): bool
    {
        return Auth::check();
    }

    public function getTransactionUrl(): string
    {
        return route('transactions.validate', ['transaction' => $this->transaction->getKey(), 'gateway' => 'WalletPaymentGateway']);
    }

    public function validateTransaction(): bool
    {
        if ($this->transaction->user_id === Auth::id()) {
            return Auth::user()->credit >= $this->transaction->amount;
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