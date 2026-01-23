<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum ProductType: string implements HasLabel
{
    use EnumHelpers;

    #[TitleFa('عادی')]
    case SIMPLE = 'S';
    #[TitleFa('دارای متغیر')]
    case VARIABLE = 'C';
    #[TitleFa('متغیر')]
    case VARIANT = 'V';
    // case BUNDLE = 'B';
    // case GROUP = 'G';
}
