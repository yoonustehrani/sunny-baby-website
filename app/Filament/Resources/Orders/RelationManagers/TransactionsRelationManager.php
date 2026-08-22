<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\Transactions\TransactionResource;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transactions';

    protected static ?string $relatedResource = TransactionResource::class;

    #[Override]
    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return parent::getTabComponent($ownerRecord, $pageClass)->icon(Heroicon::DocumentCurrencyDollar);
    }

    public function table(Table $table): Table
    {
        
        return $table
            ->headerActions([
                CreateAction::make()
                    ->modal()
                    ->schema([
                        Hidden::make('user_id')->default($this->getOwnerRecord()->user_id),
                        Grid::make(2)->schema([
                            TextInput::make('tracking_code')
                                ->label('شناسه رهگیری'),
                            Select::make('method')
                                ->options([
                                    
                                ])
                        ])
                    ]),
            ])->recordUrl(
                fn ($record) => TransactionResource::getUrl('view', ['record' => $record])
            );
    }
}
