<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\OrderStatus;
use App\Enums\UserRoleType;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\AffiliateCommission;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $relatedResource = OrderResource::class;

    public function table(Table $table): Table
    {
        $headerActions = $table->getHeaderActions();
        if ($this->getOwnerRecord()->role_type === UserRoleType::AFFILIATE) {
            $headerActions[] = Action::make('submit_commission')
                ->label('محاسبه پورسانت')
                ->modalHeading('محاسبه پورسانت ' . $this->getOwnerRecord()->name)
                ->color('secondary')
                ->disabled(function() use($table) {
                    $dates = $table->getFiltersForm()->getRawState()['dates'];
                    return !(filled($dates['start_date']) && filled($dates['end_date']));
                })
                ->tooltip(fn($action) => $action->isDisabled() ? 'تاریخ شروع و پایان را در فیلترها مشخص کنید.' : '')
                ->icon(Heroicon::CurrencyDollar)
                ->modal()
                ->action(function(?array $data, Schema $schema) {
                    $user = $this->getOwnerRecord();
                    if ($user->commissions()->where('start_date', $data['start_date'])->orWhere('end_date', $data['end_date'])->exists()) {
                        throw ValidationException::withMessages([
                            $schema->getComponent('start_date')->getStatePath() =>
                                'برای این تاریخ قبلاً پورسانت ثبت شده است.',
                            $schema->getComponent('end_date')->getStatePath() =>
                                'برای این تاریخ قبلاً پورسانت ثبت شده است.',
                        ]);
                    }
                    $comission = $user->commissions()->save(new AffiliateCommission($data));
                    if ($comission) {
                        Notification::make('commission-' . $comission->getKey())
                            ->body('پورسانت برای کاربر ایجاد شد.')
                            ->success()
                            ->send();
                    }
                })
                ->schema(function(Table $table) {
                    $dates = $table->getFiltersForm()->getRawState()['dates'];
                    $results = get_user_orders_count_and_sum(
                        $this->getOwnerRecord()->getKey(),
                        $dates['start_date'],
                        $dates['end_date']
                    );
                    return [
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->jalali()
                                    ->label('تاریخ شروع')
                                    ->default($dates['start_date'])
                                    ->disabled()
                                    ->required()
                                    ->saved(),
                                DatePicker::make('end_date')
                                    ->jalali()
                                    ->label('تاریخ پایان')
                                    ->default($dates['end_date'])
                                    ->disabled()
                                    ->required()
                                    ->saved(),
                                TextInput::make('percentage')
                                    ->label('درصد پورسانت')
                                    ->hint('مبنای محاسبه پورسانت')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->default(5)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function($state, Set $set) use($results) {
                                        $set('amount', calculate_commission($state, $results->total_paid_sum));
                                    })
                                    ->saved(false),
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
                                        ->label('پورسانت')
                                        ->default(fn(Get $get) => calculate_commission($get('percentage'), $results->total_paid_sum))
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
                ->modalSubmitActionLabel('ایجاد پورسانت');
        }
        return $table
            ->headerActions($headerActions);
    }
}
