<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum ComparingOperatorType: string implements HasLabel
{
    use EnumHelpers;
    
    // #[TitleFa('و')]
    // case AND;
    // #[TitleFa('یا')]
    // case OR;
    #[TitleFa('شامل بشود')]
    case IN = 'in';
    #[TitleFa('شامل نشود')]
    case NOT_IN = 'not in';
    #[TitleFa('بیشتر از')]
    case GREATER = 'gt';
    #[TitleFa('بیشتر مساوی')]
    case GREATER_OR_EQUAL = 'gte';
    #[TitleFa('کمتر از')]
    case LESS = 'l';
    #[TitleFa('کمتر مساوی')]
    case LESS_OR_EQUAL = 'le';
    #[TitleFa('برابر با')]
    case EQUAL = '=';
    #[TitleFa('برابر نباشد با')]
    case NOT_EQUAL = '!=';
}
