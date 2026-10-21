<?php

namespace App\Filament\Traits;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Override;

trait StatsPageDatesMethods {
    public ?array $data = [];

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

    public function getDateForm(Schema $schema, array $extra = []): Schema
    {
        return $schema
            ->schema([
                Section::make('فیلتر کردن آمار')
                    ->columnSpanFull()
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
                        ...$extra
                    ])
                    ->footerActions([
                        Action::make('submit')
                            ->submit(null)
                            ->label('اعمال')
                    ])
                    ->footerActionsAlignment(Alignment::Center)
                    ->columns(2),
            ])
            ->statePath('data');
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