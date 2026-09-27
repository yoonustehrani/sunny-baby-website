<?php

namespace App\Filament\Resources\Users\Widgets\General;

use App\Enums\UserRoleType;
use App\Filament\Resources\Users\Widgets\Traits\HasGenralBaseQuery;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Override;

class BuyerBarChart extends ChartWidget
{
    use HasGenralBaseQuery;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    #[Override]
    public function getHeading(): string|Htmlable|null
    {
        return 'خریداران - بر حسب نقش کاربر';
    }

    protected function getData(): array
    {
        $endDate = $this->endDate ?: now()->format('Y-m-d');     

        $diffInMonths = intval(jalali($this->startDate)->toCarbon()->diffInMonths(
            jalali($endDate)->toCarbon()
        ));
        
        $diffInDays = intval(jalali($this->startDate)->toCarbon()->diffInDays(
            jalali($endDate)->toCarbon()
        ));

        $monthly = $diffInMonths > 2;

        $labels = [];
        $jalaliStart = jalali($this->startDate);

        if ($monthly) {
            for ($i = 0; $i < ($diffInMonths + 1); $i++) { 
                $new = $i == 0 ? $jalaliStart : $jalaliStart->addMonths($i);
                $labels[] = $new->format('Y/F');
                unset($new);
            }
        } else {
            for ($i = 0; $i < ($diffInDays + 1); $i++) { 
                $new = $i == 0 ? $jalaliStart : $jalaliStart->addDays($i);
                $labels[] = $new->format('Y/m/d');
                unset($new);
            }
        }

        $items = $this->getBaseQueryClone()
            ->select('orders.id as order_id', 'orders.status', 'orders.created_at', 'orders.updated_at', 'orders.user_id', 'users.role_type')
            ->join(
                'users',
                fn($q) => $q->on('orders.user_id', '=', 'users.id')->when($this->role_types, fn($q2) => $q2->whereIn('users.role_type', $this->role_types))
            )
            ->get();

        $items = $items->map(fn($item) => [
            'order_id' => $item->order_id,
            'user_id' => $item->user_id,
            'role_type' => $item->role_type,
            'label' => $monthly ? jalali($item->updated_at)->format('Y/F') : jalali($item->updated_at)->format('Y/m/d')
        ]);

        $datasets = $items->groupBy('role_type')
            ->map(
                fn($ar) => $ar->groupBy('label')
                    ->map(fn($arr) => $arr->unique('user_id')->count())
            );

        $x = [
            'datasets' => $datasets->map(function($data, $key) use ($labels) {
                $role = UserRoleType::tryFrom($key);
                $color = FilamentColor::getColor($role?->getColor() ?? 'primary')[500];
                return [
                    'data' => array_map(fn($label) => $data[$label] ?? null, $labels),
                    'label' => $role?->getLabel(),
                    'backgroundColor' => [get_transparent_oklch($color, 20)],
                    'borderColor' => [$color]
                ];
            })->values()->toArray(),
            'labels' => $labels
        ];

        return $x;
    }

    #[Override]
    protected function getOptions(): array|RawJs|null
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    // 'type' => 'logarithmic',
                    // 'min' => 0.9,
                    'ticks' => [
                        'precision' => 0,
                        // 'stepSize' => 1
                    ]
                ]
            ]
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
