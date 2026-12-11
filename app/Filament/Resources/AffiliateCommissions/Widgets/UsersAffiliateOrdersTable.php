<?php

namespace App\Filament\Resources\AffiliateCommissions\Widgets;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Reactive;
use Override;

class UsersAffiliateOrdersTable extends TableWidget
{
    #[Reactive]
    public ?int $user_id;

    #[Reactive]
    public ?string $start_date;

    #[Reactive]
    public ?string $end_date;

    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected function getTableHeading(): string|Htmlable|null
    {
        return 'سفارش های همکار' . ' ' . User::find($this->user_id)->name;
    }

    public function table(Table $table): Table
    {
        return OrdersTable::configure($table)
            ->filters([])
            ->headerActions([])
            ->toolbarActions([])
            ->recordActions([])
            ->query(fn (): Builder => Order::query()->whereUserId($this->user_id)->whereDate('created_at', '>=', $this->start_date)->whereDate('created_at', '<=', $this->end_date));
        // return $table
            
        //     ->columns([
        //         //
        //     ])
        //     ->filters([
        //         //
        //     ])
        //     ->headerActions([
        //         //
        //     ])
        //     ->recordActions([
        //         //
        //     ])
        //     ->toolbarActions([
        //         BulkActionGroup::make([
        //             //
        //         ]),
        //     ]);
    }
}
