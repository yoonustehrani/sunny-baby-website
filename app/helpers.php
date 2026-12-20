<?php

use App\Enums\ComparingOperatorType;
use App\Enums\ProductType;
use App\Facades\Shipping;
use App\HasAttributeKeyLabels;
use App\Models\Address;
use App\Models\Category;
use App\Models\File;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Shipping\Carrier;
use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Milon\Barcode\Facades\DNS1DFacade;
use Spatie\Activitylog\Facades\Activity;

if (! function_exists('farsi_numbers')) {
    function farsi_numbers(int|string $number) {
        if (is_integer($number)) {
            $number = strval($number);
        }
        $englishNumbers = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        $persianNumbers = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        
        return str_replace($englishNumbers, $persianNumbers, $number);
    }
}

if (! function_exists('english_numbers')) {
    function english_numbers(int|string|null $number) {
        if (! $number) {
            return null;
        }
        $englishNumbers = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        $persianNumbers = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        
        return str_replace($persianNumbers, $englishNumbers, $number);
    }
}

if (! function_exists('format_price')) {
    function format_price(int|array $price) {
        if (is_array($price)) {
            $price = array_unique($price);
            sort($price);
            if (count($price) > 1) {
                $price = number_format(array_first($price)) . ' - ' . number_format(array_last($price));
            } else {
                $price = number_format($price[0]);
            }
        }
        if (is_int($price)) {
            $price = number_format($price);
        }
        return sprintf("%s تومان", $price);
    }
}

if (! function_exists('random_price')) {
    function random_price() {
        $root = random_int(10, 100);
        return $root * 10 * 1000;
    }
}

if (! function_exists('round_price')) {
    function round_price(int $price)
    {
        return intval(
            round(intval($price) / 1000, 1)
        ) * 1000;
    }
}

if (! function_exists('clean_string')) {
    function clean_string(string $string)
    {
        return preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $string);
    }
}

if (! function_exists('quote_str')) {
    function quote_str(string $string)
    {
        return str($string)->append('"')->prepend('"')->value();
    }
}

if (! function_exists('unquote_str')) {
    function unquote_str(string $string)
    {
        if (str_starts_with($string, '"') && str_ends_with($string, '"')) {
            return preg_replace(['/^\'/', '/\'$/'], ['', ''], $string);
        }
        return $string;
    }
}

if (! function_exists('slugify')) {
    function slugify(string $string)
    {
        return str_replace(' ', '-', $string);
    }
}

if (! function_exists('buildCategoryTree')) {
    function buildCategoryTree(array $categories, $parentId = null, $parent_key = 'parent_id', $id_key = 'id'): array
    {
        $branch = [];

        foreach ($categories as $category) {
            if ($category[$parent_key] == $parentId) {
                $children = buildCategoryTree($categories, $category[$id_key], $parent_key, $id_key);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }
}

if (! function_exists('flattenCategoryTree')) {
    function flattenCategoryTree(array|Collection $categories, int $level = 0): array
    {
        if (! is_array($categories)) {
            $categories = $categories->toArray();
        }
        $result = [];

        foreach ($categories as $category) {
            $result[$category['id']] = str_repeat('- ', $level) . $category['name'];

            if (!empty($category['children'])) {
                $result += flattenCategoryTree($category['children'], $level + 1);
            }
        }

        return $result;
    }   
}

if (! function_exists('get_carrier')) {
    function get_carrier(string $class, Address $address, int $weight): Carrier
    {
        return Shipping::carrier($class)->setAddress($address)->setWeight($weight);
    }
}

if (! function_exists('generate_otp_code')) {
    function generate_otp_code($length = 4)
    {
        $code = '';
        for ($i=0; $i < $length; $i++) { 
            $number = random_int(0, 9);
            $code .= $number;
        }
        for ($i=0; $i < $length; $i++) { 
            $code = str_shuffle($code);
        }
        return $code;
    }
}

if (! function_exists('dynamic_compare')) {
    function dynamic_compare(mixed $value1, mixed $value2, ComparingOperatorType $operator): bool
    {
        switch ($operator) {
            // case ComparingOperatorType::AND:
            //     return $value1 && $value2;
            // case ComparingOperatorType::OR:
            //     return $value1 || $value2;
            case ComparingOperatorType::EQUAL:
                return $value1 == $value2;
            case ComparingOperatorType::NOT_EQUAL:
                return $value1 != $value2;
            case ComparingOperatorType::IN:
                return in_array($value1, $value2);
            case ComparingOperatorType::NOT_IN:
                return ! in_array($value1, $value2);
            case ComparingOperatorType::GREATER:
                return $value1 > $value2;
            case ComparingOperatorType::GREATER_OR_EQUAL:
                return $value1 >= $value2;
            case ComparingOperatorType::LESS:
                return $value1 < $value2;
            case ComparingOperatorType::LESS_OR_EQUAL:
                return $value1 <= $value2;
            default:
                throw new Exception('Operator does not exists');
        }
    }
}

if (! function_exists('get_payment_gateway')) {
    function get_payment_gateway(string $gatewayClass, Transaction $transaction)
    {
        return app($gatewayClass, compact('transaction'));
    }
}

if (!function_exists('get_initials')) {
    function get_initials(string $string): string
    {
        $words = preg_split('/\s+/u', trim($string), -1, PREG_SPLIT_NO_EMPTY);

        return Str::substr($words[0], 0, 1);
    }
}

// if (! function_exists('jalali')) {
//     function jalali(Carbon $date, string $format = '%Y/%m/%d') {
//         return \Morilog\Jalali\Jalalian::forge($date)->format($format);
//     }
// }

if (! function_exists('adjustBrightness')) {
    function adjustBrightness(string $hex, int $percent) {
        // Remove '#' if present
        $hex = str_replace('#', '', $hex);

        // Convert to RGB
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Adjust brightness
        $r = max(0, min(255, $r + ($r * $percent / 100)));
        $g = max(0, min(255, $g + ($g * $percent / 100)));
        $b = max(0, min(255, $b + ($b * $percent / 100)));

        // Convert back to hex
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }
}

if (! function_exists('makeGradient')) {
    function makeGradient(string $baseColor) {
        $color1 = adjustBrightness($baseColor, 0); // lighten by 50%
        $color2 = adjustBrightness($baseColor, -20); // darken by 30%

        return "linear-gradient(135deg, $color1 0%, $color2 100%)";
    }
}

if (! function_exists('routeIs')) {
    function routeIs(string $name)
    {
        return Route::currentRouteName() == $name;
    }
}

if (! function_exists('cart')) {
    function cart(?bool $isAffiliate = null): CartService
    {
        if ($isAffiliate !== null) {
            return CartService::forContext($isAffiliate);
        }

        return app(CartService::class);
    }
}

if (! function_exists('affiliate_cart')) {
    function affiliate_cart(): CartService
    {
        return cart(isAffiliate: true);
    }
}

if (! function_exists('get_url_path')) {
    function get_url_path(string $url): string
    {
        return preg_replace('#^https?://[^/]+#', '', $url);
    }
}

if (! function_exists('throwRelationshipTypeError')) {
    function throwRelationshipTypeError(string $relationName, string $recordClassName): never
    {
        throw new Exception($relationName . " on class " . $recordClassName . " must be either of type MorphOne or Morphmany");
    }
}

if (! function_exists('activity_log_causer_block')) {
    function activity_log_causer_block(Model $causer, callable $callback)
    {
        return Activity::defaultCauser($causer, $callback);
    }
}

if (! function_exists('get_payment_gateways')) {
    function get_payment_gateways() {
        return collect(\App\Facades\Payment::getGateways())->mapWithKeys(fn($class) => [
            $class => \App\Facades\Payment::getGateway($class)
        ])->filter(fn($x) => $x->isActive())->toArray();
    }
}

if (! function_exists('zero_if_negative')) {
    function zero_if_negative(int $number)
    {
        return $number < 0 ? 0 : $number;
    }
}

if (! function_exists('get_transparent_oklch')) {
    function get_transparent_oklch(string $oklch, int $percentage)
    {
        if (! str_starts_with($oklch, 'oklch')) {
            $oklch = "oklch({$oklch})";
        }

        $bgValue = preg_replace('/(?=\)$)/', " / $percentage%", $oklch);

        return $bgValue;
    }
}

if (! function_exists('get_config')) {
    function get_config(string $key)
    {
        return Setting::getConfig($key);
    }
}

if (! function_exists('generate_barcode')) {
    function generate_barcode(string $text)
    {
        return DNS1DFacade::getBarcodeSVG(
            code: $text,
            type: 'C128',
            h: 26,
            showCode: false
        );
    }
}

if (! function_exists('getProductCoverImage')) {
    function getProductCoverImage(Product $product): ?File
    {
        $image = $product->cover_images->count() > 0 ? $product->cover_images->first() : $product->cover_image;
        if(!$image && $product->parent_id) {
            $image = $product->parent->cover_images->first();
        }
        return $image?->file;
    }
}


if (! function_exists('product_select_option_html')) {
    function product_select_option_html(Product $product)
    {
        $img = '';
        $relation = $product->type === ProductType::VARIANT ? $product->cover_image : ($product->cover_images[0] ?? null);

        if ($relation) {
            $img = <<<HTML
                <img class="h-15 w-auto rounded-md shadow-md" src="{$relation->file->thumbnail_url}">
            HTML;
        }

        $sku = $product->sku ? 'کد ' . $product->sku : '';

        return <<<HTML
            <div class="flex items-center gap-2">
                {$img}
                <p class="text-sm">{$product->title}</p>
                <span>{$sku}</span>
            </div>
        HTML;
    }
}

if (! function_exists('get_categories_tree')) {
    function get_categories_tree()
    {
        return Cache::remember('category-tree-flattened', 60 * 10, function() {
            $categories = Category::all();
            return flattenCategoryTree(
                buildCategoryTree($categories->toArray())
            );
        });
    }
}

if (! function_exists('get_filament_colors')) {
    function get_filament_colors(): SupportCollection
    {
        return collect([Color::Amber, Color::Purple, Color::Blue, Color::Green, Color::Red, Color::Pink, Color::Gray])->map(fn($x) => $x[500]);
    }
}

if (! function_exists('calculate_commission')) {
    function calculate_commission(float|int $percentage, int $amount) {
        $percentage = intval($percentage * 100);
        return ($amount * $percentage) / 10_000;
    }
}

if (! function_exists('get_user_order_totals')) {
    function get_user_orders_count_and_sum(int $userId, string $startDate, string $endDate) {
        return Order::query()
            ->whereUserId($userId)
            ->paid()
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->select([
                DB::raw('COUNT(id) as orders_count'),
                DB::raw('SUM(total_paid) as total_paid_sum')
            ])->first();
    }
}

if (! function_exists('check_or_cross')) {
    function check_or_cross(int|bool $bool)
    {
        return boolval($bool) ? '✅' : '❌';
    }
}

if (! function_exists('formatCastedAttributes')) {
    function formatCastedAttributes(array $attributes, Model $record): array {
        $subjectClass = $record->subject_type;

        if (! $subjectClass || ! class_exists($subjectClass)) {
            return $attributes;
        }

        $model = new $subjectClass;
        $model->setRawAttributes($attributes);

        return collect($attributes)->mapWithKeys(function ($value, $key) use ($model) {
            $casted = $model->getAttribute($key);

            // Convert casted objects/enums into printable values for the KeyValue field
            $formatted = match (true) {
                $casted instanceof HasLabel => $casted->getLabel(),
                $casted instanceof \BackedEnum => $casted->value,
                $casted instanceof \UnitEnum => $casted->name,
                $casted instanceof \DateTimeInterface => $casted->format('Y-m-d H:i:s'),
                is_array($casted), is_object($casted) => json_encode($casted),
                default => $casted,
            };

            if ($model instanceof HasAttributeKeyLabels) {
                $key = $model->getAttributeKeyLabels()[$key] ?? $key;
            };

            return [$key => $formatted];
        })->all();
    }
}