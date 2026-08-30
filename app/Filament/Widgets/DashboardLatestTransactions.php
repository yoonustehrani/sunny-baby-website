<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Transaction;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class DashboardLatestTransactions extends TableWidget
{
    use HasWidgetShield;
    
    protected static ?string $heading = 'آخرین تراکنش ها';

    protected static function getWidgetPermission(): ?string
    {
        return 'ViewAny:Transaction';
    }

    public function table(Table $table): Table
    {
        return TransactionResource::table($table)
            ->query(fn (): Builder => Transaction::query()->latest())
            ->filters([]);
    }
}
