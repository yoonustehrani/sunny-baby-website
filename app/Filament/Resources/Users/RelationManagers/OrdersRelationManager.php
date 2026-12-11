<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\OrderStatus;
use App\Enums\UserRoleType;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $relatedResource = OrderResource::class;

    public function table(Table $table): Table
    {
        $headerActions = $table->getHeaderActions();
        if ($this->getOwnerRecord()->role_type === UserRoleType::AFFILIATE) {
            $headerActions[] = Action::make('submit_commission')
                ->label('محاسبه کمیسیون')
                ->modalHeading('محاسبه کمیسیون ' . $this->getOwnerRecord()->name)
                ->color('secondary')
                ->disabled(function() use($table) {
                    $dates = $table->getFiltersForm()->getRawState()['dates'];
                    return !(filled($dates['start_date']) && filled($dates['end_date']));
                })
                ->tooltip(fn($action) => $action->isDisabled() ? 'تاریخ شروع و پایان را در فیلترها مشخص کنید.' : '')
                ->icon(Heroicon::CurrencyDollar)
                ->modal()
                ->schema(function(Table $table) {
                    $dates = $table->getFiltersForm()->getRawState()['dates'];
                    $query = Order::query()
                        ->whereUserId($this->getOwnerRecord()->getKey())
                        ->paid()
                        ->where('created_at', '>=', $dates['start_date'])
                        ->where('created_at', '<=', $dates['end_date']);
                    $results = $query->select([
                        DB::raw('COUNT(id) as orders_count'),
                        DB::raw('SUM(total_paid) as total_paid_sum')
                    ])->first();

                    return [
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->jalali()
                                    ->label('تاریخ شروع')
                                    ->default($dates['start_date'])
                                    ->disabled(),
                                DatePicker::make('end_date')
                                    ->jalali()
                                    ->label('تاریخ پایان')
                                    ->default($dates['end_date'])
                                    ->disabled(),
                                TextInput::make('percentage')
                                    ->label('درصد کمیسیون')
                                    ->hint('مبنای محاسبه کمیسیون')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->default(5)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function($state, Set $set) use($results) {
                                        $percentage = intval($state * 100);
                                        $amount = ($results->total_paid_sum * $percentage) / 10_000;
                                        $set('amount', $amount);
                                    }),
                                Section::make([
                                    TextEntry::make('orders-count')
                                        ->label('تعداد سفارش های موفق')
                                        ->state($results->orders_count)
                                        ->suffix(' عدد'),
                                    TextEntry::make('orders-count')
                                        ->label('مجموع پرداختی')
                                        ->state($results->total_paid_sum)
                                        ->numeric()
                                        ->suffix(' تومان'),
                                    TextInput::make('amount')
                                        ->label('کمیسیون')
                                        ->numeric()
                                        ->prefix(' تومان')
                                        ->minValue(0)
                                        ->integer()
                                        ->required()
                                        ->extraAttributes(['dir' => 'ltr'])
                                        ->mask(RawJs::make('$money($input)'))
                                        ->stripCharacters(',')
                                    ])->columnSpanFull()
                                    ->columns([3]),
                                TextInput::make('extras')
                                    ->label('کسر / اضافه')
                                    ->default(0)
                                    ->required()
                                    ->numeric()
                                    ->prefix(' تومان')
                                    ->integer()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(','),
                                Textarea::make('notes')
                                    ->label('توضیحات')
                                    ->columnSpan(2)
                            ])->columns(3)
                    ];
                })
                ->modalSubmitActionLabel('ایجاد کمیسیون');
        }
        return $table
            ->headerActions($headerActions);
    }
}
