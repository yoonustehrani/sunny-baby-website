<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum DiscountMethod: string implements HasLabel
{
    use EnumHelpers;
    
    #[TitleFa('درصد')]
    case PERCENTAGE = 'P';
    #[TitleFa('قیمت ثابت')]
    case FIXED_AMOUNT = 'A';
}
