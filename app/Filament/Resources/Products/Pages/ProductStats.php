<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\ProductOrderTypePieChart;
use App\Filament\Resources\Products\Widgets\ProductSalesChart;
use App\Filament\Resources\Products\Widgets\ProductSalesTotalChart;
use App\Filament\Resources\Products\Widgets\ProductStatsOverview;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Morilog\Jalali\Jalalian;
use Override;

class ProductStats extends ViewRecord
{
    use InteractsWithForms;

    protected static string $resource = ProductResource::class;

    protected string $view = 'filament.resources.products.pages.product-stats';

    public ?array $data = [];

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return 'آمار محصول: ' . $this->record->title;
    }

    #[Override]
    public function getSubheading(): string|Htmlable|null
    {
        $subTitle = '';

        if ($this->data['startDate']) {
            $subTitle .= 'از تاریخ ' . jalali(Carbon::parse($this->data['startDate']))->format('j F Y') . ' — ';
        }

        if ($this->data['endDate']) {
            $subTitle .= 'تا تاریخ ' . jalali(Carbon::parse($this->data['endDate']))->format('j F Y');
        }

        return $subTitle;
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_if($this->record->type === ProductType::VARIANT, 403);

        // Single array, with dates formatted as strings
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
        ]);
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProductStatsOverview::class,
            ProductOrderTypePieChart::class,
            ProductSalesTotalChart::class,
            ProductSalesChart::class
        ];
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('فیلتر کردن آمار')
                    ->schema([
                        Flex::make([
                            Action::make('today')
                                ->label('امروز')
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $set('startDate', now()->format('Y-m-d'));
                                    $set('endDate', null);
                                }),
                            Action::make('thisWeek')
                                ->label('این هفته')
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $set('startDate', jalali(now())->getFirstDayOfWeek()->toCarbon()->format('Y-m-d'));
                                    $set('endDate', null);
                                }),
                            Action::make('thisMonth')
                                ->label('این ماه')
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $set('startDate', $this->getFirstDayOfMonth());
                                    $set('endDate', null);
                                }),
                            Action::make('lastMonth')
                                ->label(fn() => jalali(now())->getFirstDayOfMonth()->subDay()->format('F'))
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $endDate = jalali(now())->getFirstDayOfMonth()->subDay();
                                    $set('startDate', $endDate->getFirstDayOfMonth()->toCarbon()->format('Y-m-d'));
                                    $set('endDate', $endDate->toCarbon()->format('Y-m-d'));
                                }),
                            Action::make('thisYear')
                                ->label('امسال')
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $set('startDate', jalali(now())->getFirstDayOfYear()->toCarbon()->format('Y-m-d'));
                                    $set('endDate', null);
                                }),
                            Action::make('lastYear')
                                ->label('پارسال')
                                ->color('gray')
                                ->action(function(Set $set) {
                                    $lastDay = jalali(now())->getFirstDayOfYear()->subDay();
                                    $set('startDate', $lastDay->getFirstDayOfYear()->toCarbon()->format('Y-m-d'));
                                    $set('endDate', $lastDay->toCarbon()->format('Y-m-d'));
                                }),
                        ])->columnSpanFull()->extraAttributes([
                            'class' => 'rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 justify-center flex-wrap',
                        ]),
                        DatePicker::make('startDate')
                            ->label('تاریخ شروع')
                            ->jalali()
                            ->format('Y/m/d')
                            ->required(),
                        DatePicker::make('endDate')
                            ->label('تاریخ پایان')
                            ->jalali()
                            ->format('Y/m/d'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->validate()) {
            return [
                'record' => $this->getRecord(),
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
            ];
        }
        return [];
    }

    protected function getToday()
    {
        return now()->format('Y-m-d');
    }

    protected function getFirstDayOfMonth()
    {
        return jalali(now())->getFirstDayOfMonth()->toCarbon()->format('Y-m-d');
    }
}