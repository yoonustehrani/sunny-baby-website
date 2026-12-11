<?php

use App\Models\AffiliateCommission;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Feature;
use App\Models\FeatureVariable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;

return [
    Brand::class => 'برند|برندها',
    User::class => 'کاربر|کاربران',
    Order::class => 'سفارش|سفارش‌ها',
    Product::class => 'محصول|محصولات',
    Transaction::class => 'تراکنش|تراکنش ها',
    Feature::class => 'ویژگی|ویژگی‌ها',
    FeatureVariable::class => 'متغیر|متغیرها',
    Category::class => 'دسته‌بندی|دسته‌بندی‌ها',
    Discount::class => 'تخفیف|تخفیف‌ها',
    Review::class => 'نظر|نظرات',
    AffiliateCommission::class => 'پورسانت همکاری|پورسانت‌های همکاری'
];