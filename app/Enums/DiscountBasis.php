<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum DiscountBasis: string implements HasLabel
{
    use EnumHelpers;

    #[TitleFa('فقط سبد فعلی')]
    case CART = 'C';

    #[TitleFa('کل سفارش')]
    case ORDER = 'O';
}
