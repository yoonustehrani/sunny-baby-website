<?php

namespace App\Enums;

use App\Attributes\TitleFa;
use App\Traits\EnumHelpers;
use Filament\Support\Contracts\HasLabel;

enum DiscountRuleType: string implements HasLabel
{
    use EnumHelpers;

    #[TitleFa('مجموع سبد')]
    case CART_TOTAL  = 'CAT';
    // #[TitleFa('دسته بندی مشتری')]
    // case CUSTOMER_SEGMENT  = 'CSG';
    #[TitleFa('تعداد سفارشات قبلی')]
    case SUCCESSFUL_PREVIOUS_ORDERS  = 'SPO';
    #[TitleFa('محصول مشخصی در سبد')]
    case SPECIFIC_PRODUCT_IN_CART  = 'PIC';
    #[TitleFa('دسته بندی مشخصی در سبد')]
    case CATEGORY_IN_CART  = 'CIC';
    #[TitleFa('استان آدرس ارسال')]
    case ORDER_ADDRESS_STATE  = 'OAS';
    #[TitleFa('شهر آدرس ارسال')]
    case ORDER_ADDRESS_CITY  = 'OAC';
    #[TitleFa('روش پرداختی')]
    case PAYMENT_METHOD = 'PMM';
    #[TitleFa('روش ارسال')]
    case SHIPPING_METHOD = 'SHM';
    // #[TitleFa('نوع سبد خرید')]
    // case CART_TYPE = 'CRT';
}
