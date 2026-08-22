<?php

namespace App\Exceptions;

use App\Models\Discount;
use Exception;
use Throwable;

class DiscountException extends Exception
{
    public function __construct(public Discount $discount, string $message)
    {
        $title = $discount->code ?: $discount->name;
        $this->message = $title . ': ' . $message;
    }
}
