<?php

namespace App\Enums;

use App\Attributes\BadgeColor;
use App\Attributes\BadgeIcon;
use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum LogName: string implements HasLabel, HasColor, HasIcon
{
    use EnumHelpers;

    #[TitleFa('پیشفرض')]
    #[BadgeColor('gray')]
    case DEFAULT = 'default';

    #[TitleFa('امنیتی')]
    #[BadgeColor('secondary')]
    #[BadgeIcon('heroicon-o-key')]
    case AUTH = 'auth';
}
