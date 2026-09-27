<?php

namespace App\Filament\Resources\Users\Widgets\General;

use App\Enums\UserRoleType;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\Traits\HasGenralBaseQuery;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UsersOrdersTable extends TableWidget
{
    use HasGenralBaseQuery;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'خریداران';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn() => $this->getBaseQueryClone()
                    ->join('users', function($join) {
                        $join->on('orders.user_id', '=', 'users.id')
                            ->when($this->role_types, fn($q) => $q->whereIn('users.role_type', $this->role_types));
                    })
                    ->groupBy('orders.user_id')
                    ->addSelect('orders.*')
                    ->addSelect('users.*')
                    ->addSelect(DB::raw('count(orders.id) as orders_count'))
                    ->addSelect(DB::raw('sum(orders.total) as orders_sum'))
            )
            ->columns([
                TextColumn::make('row')
                    ->translateLabel()
                    ->rowIndex(),
                TextColumn::make('name')
                    ->translateLabel()
                    ->url(fn($record) => UserResource::getUrl('view', ['record' => $record->user_id]))
                    ->color('info')
                    ->searchable(),
                TextColumn::make('role_type')
                    ->translateLabel()
                    ->formatStateUsing(fn($state) => UserRoleType::tryFrom($state)?->getLabel()),
                TextColumn::make('orders_count')
                    ->label('تعداد سفارش‌ها')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('orders_sum')
                    ->label('مجموع خرید')
                    ->numeric()
                    ->suffix('تومان')
                    ->sortable()
            ])
            ->defaultSort('orders_sum', 'desc')
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //
                ]),
            ]);
    }
}
