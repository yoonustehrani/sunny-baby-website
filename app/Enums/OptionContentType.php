<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum OptionContentType: string implements HasLabel
{
    use EnumHelpers;

    #[TitleFa('متنی')]
    case SIMPLE = 'T';
    #[TitleFa('رنگ')]
    case COLOR = 'C';
    #[TitleFa('تصویر')]
    case IMAGE = 'I';
}
