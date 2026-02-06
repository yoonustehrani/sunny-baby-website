<?php

namespace App\Enums;

use App\Attributes\BadgeColor;
use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TransactionStatus: int implements HasLabel, HasColor
{
    use EnumHelpers;

    #[BadgeColor('warning')]
    #[TitleFa('در انتظار پرداخت')]
    case PENDING = 0;

    #[BadgeColor('success')]
    #[TitleFa('پرداخت موفق')]
    case PAID = 1;

    #[BadgeColor('danger')]
    #[TitleFa('خطا در پرداخت')]
    case ERROR = 2;

    #[BadgeColor('gray')]
    #[TitleFa('لغو شده')]
    case CANCELLED = 3;
}
