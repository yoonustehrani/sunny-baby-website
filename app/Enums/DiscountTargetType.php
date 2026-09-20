<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum DiscountTargetType: string implements HasLabel
{
    use EnumHelpers;
    // #[TitleFa('محصول')]
    // case PRODUCT = 'P';
    #[TitleFa('هزینه ارسال')]
    case SHIPPING = 'S';
    
    #[TitleFa('پرداختی سفارش')]
    case ORDER = 'O';
}
