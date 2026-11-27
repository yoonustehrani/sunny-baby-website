<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum ShipmentPayType: int implements HasLabel
{
    use EnumHelpers;

    #[TitleFa('رایگان')]
    case FREE = 0;

    #[TitleFa('عادی')]
    case PREPAID = 1;

    #[TitleFa('پس‌کرایه')]
    case FREIGHT_FORWARD = 2;
}
