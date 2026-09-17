<?php

namespace App\Traits;

use App\Facades\SMS;
use App\Facades\Swal;
use App\Models\AuthCode;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session as FacadesSession;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;

trait LoginMethods
{
    use LivewireAlerts;

    #[Session]
    #[Validate('required|digits:11|regex:/09[0-9]{9}/')]
    public string $phone_number = '';

    #[Validate('required|string|numeric|regex:/[0-9]{4}/')]
    public ?string $code = null;

    #[Session]
    public bool $final = false;

    protected function getItemInEnglishNumbers(string $key): string|null
    {
        return english_numbers($this->{$key}) ?: null;
    }

    public function prev()
    {
        $this->final = false;
    }

    public function submit()
    {
        $phone_number = $this->getItemInEnglishNumbers('phone_number');
        $code = $this->getItemInEnglishNumbers('code');
        if (! $this->final && ! $this->code && $this->validateOnly('phone_number')) {
            $this->final = true;
            $authCodeModel = $this->getFreshAuthCode();
            return;
        }
        $this->validate();
        $authCodeModel = AuthCode::wherePhoneNumber($phone_number)->first();
        if (! $authCodeModel) {
            $this->final = false;
            return;
        }
        if ($authCodeModel->is_expired) {
            $this->final = false;
            $this->code = '';
            $this->addError('code', __('OTP code is expired. Ask for a new one and try again.'));
            return;
        }
        if ($authCodeModel->code != $code) {
            $this->addError('code', __('Invalid code'));
            return;
        }
        $user = User::firstOrCreate(compact('phone_number'));
        $this->reset();
        Auth::login($user);
        FacadesSession::regenerate();
        $this->dispatch('user-logged-in');
        
        if ($this->redirect) {
            $this->redirectIntended(default: route('user-account.dashboard', absolute: false));
        }
    }

    protected function getFreshAuthCode(): AuthCode
    {
        $phone_number = $this->getItemInEnglishNumbers('phone_number');
        $code = generate_otp_code();
        SMS::sendOTP($phone_number, $code);
        return AuthCode::query()->updateOrCreate(
            compact('phone_number'),
            ['code' => $code, 'expires_at' => now()->addMinutes(5)]
        );
    }

    public function resendCode()
    {
        $throttleKey = 'resendCode:' . $this->getItemInEnglishNumbers('phone_number');
        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $secondsLeft = RateLimiter::availableIn($throttleKey);
            $humanReadableTime = now()->addSeconds($secondsLeft)
                ->diffForHumans();

            $this->alert(Swal::error("درخواست شما بیش از حد معین شده است. می‌توانید {$humanReadableTime} تلاش کنید."));
            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $otpKey = 'resend-otp:' . $this->getItemInEnglishNumbers('phone_number');
        if (RateLimiter::tooManyAttempts($otpKey, 4)) {
            $secondsLeft = RateLimiter::availableIn($otpKey);
            $humanReadableTime = now()->addSeconds($secondsLeft)
                ->diffForHumans();

            $this->alert(Swal::error("درخواست روزانه شما برای ارسال کد فعال سازی بیش از حد معین شده است. می‌توانید {$humanReadableTime} تلاش کنید."));
            return;
        }

        try {
            $this->getFreshAuthCode();
            RateLimiter::hit($otpKey, 86400);
            $this->alert(Swal::info('کد جدید به شماره شما ارسال شد'));
            $this->dispatch('next-opt-request', datetime: now()->addMinute());
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }
}
