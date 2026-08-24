<?php

namespace App\Services\SMS\Providers;

use Illuminate\Support\Facades\Log;

abstract class SMSProvider
{
    abstract public function sendPattern(string $to, string $pattern, array $data);
    abstract protected function getOTPPatternCode(): string;
    abstract protected function sendHTTPRequest(string $url, array $data = [], $auth = false);

    public function sendOTP(string $to, string $code)
    {
        return $this->sendPattern($to, $this->getOTPPatternCode(), compact('code'));
    }

    protected function sendRequest(string $url, array $data = [], $auth = false)
    {
        if (config('services.sms.enabled')) {
            return $this->sendHTTPRequest($url, $data, $auth);
        }
        Log::info('NEW SMS Request');
        Log::info("To: $url, Data:");
        Log::info($data);
    }
}
