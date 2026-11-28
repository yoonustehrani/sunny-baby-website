<?php

namespace App\Filament\Resources\Transactions;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Filament\Resources\Transactions\Pages\CreateTransaction;
use App\Filament\Resources\Transactions\Pages\EditTransaction;
use App\Filament\Resources\Transactions\Pages\ListTransactions;
use App\Filament\Resources\Transactions\Pages\ViewTransaction;
use App\Filament\Resources\Transactions\Schemas\TransactionForm;
use App\Filament\Resources\Transactions\Tables\TransactionsTable;
use App\Models\Transaction;
use App\Traits\TranslatableFilamentModelLabels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;
use UnitEnum;

class TransactionResource extends Resource
{
    use TranslatableFilamentModelLabels;
    
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|UnitEnum|null $navigationGroup = 'امور مالی';

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        return Transaction::query()->where('status', TransactionStatus::AWAITING_CONFIRMATION)->count();
    }

    #[Override]
    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return TransactionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransactionsTable::configure($table)->defaultSort('created_at', 'desc');
    }

    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Grid::make(6)
                ->schema([
                    Grid::make(1)
                        ->schema([
                            Section::make()
                                ->columns(3)
                                ->schema([
                                    TextEntry::make('method')
                                        ->label('روش پرداخت')
                                        ->formatStateUsing(fn(Model $record) => $record->getMethod()?->getName())
                                        ->placeholder('-'),
                                    TextEntry::make('amount')
                                        ->label('مبلغ')
                                        ->numeric()
                                        ->suffix(' تومان'),
                                    TextEntry::make('payable_type')
                                        ->label('بابت')
                                        ->formatStateUsing(function ($state, Model $record) {
                                            $modelResource = filament()->getModelResource($state);
                                            if ($modelResource) {
                                                $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                                                return $modelResource::getModelLabel() . ' > ' . $record->payable->{$attr};
                                            }
                                        })
                                        ->url(function ($state, Model $record) {
                                            return filament()->getResourceUrl($state, 'view', ['record' => $record->payable_id]);
                                        })
                                        ->color('info'),
                                    TextEntry::make('status')
                                        ->label('وضعیت')
                                        ->badge(),
                                    TextEntry::make('tracking_code')
                                        ->label('کد پیگیری'),
                                    TextEntry::make('paid_at')
                                        ->label('تاریخ پرداخت')
                                        ->jalaliDateTime()
                                        ->placeholder('-')
                                ]),
                            Section::make('جزئیات پرداخت')
                                ->visible(fn(Model $record) => $record->meta)
                                ->schema([
                                    ImageEntry::make('meta.receipt_url')
                                        ->visible(fn(Model $record) => isset($record->meta->receipt_url))
                                        ->label('تصویر فیش واریزی')
                                        ->url(fn ($state) => $state)
                                        ->openUrlInNewTab(),
                                    Action::make('approve')
                                        ->label('تایید تراکنش کارت‌به‌کارت')
                                        ->icon('heroicon-o-check-circle')
                                        ->color('success')
                                        ->action(fn($livewire, Transaction $record) => $livewire->redirect(
                                            route('transactions.validate', ['transaction' => $record->id, 'gateway' => array_last(explode('\\', $record->method)), 'redirect_back' => true])
                                        ))
                                        ->requiresConfirmation()
                                        ->visible(fn(Model $record) => $record->status === TransactionStatus::AWAITING_CONFIRMATION),
                                    Grid::make()
                                        ->columnSpanFull()
                                        ->visible(fn(Model $record) => isset($record->meta->trx))
                                        ->schema([
                                            TextEntry::make('meta.trx.Reference ID')
                                                ->label('شناسه تراکنش'),
                                            TextEntry::make('meta.trx.Card PAN')
                                                ->label('شماره کارت'),
                                            TextEntry::make('meta.trx.Fee')
                                                ->numeric()
                                                ->label('کارمزد')
                                                ->suffix(' ریال'),
                                        ]),
                                    KeyValueEntry::make('meta')
                                        ->label('متا'),
                                ])
                        ])
                        ->columnSpan(4),
                    Grid::make(1)
                        ->schema([
                            Section::make('مشتری')
                                ->schema([
                                    TextEntry::make('user.name')->translateLabel(),
                                    TextEntry::make('user.phone_number')->translateLabel()
                                ])
                        ])
                        ->columnSpan(2)
                ])->columnSpanFull()
        ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
            'create' => CreateTransaction::route('/create'),
            'view' => ViewTransaction::route('/{record}'),
            'edit' => EditTransaction::route('/{record}/edit'),
        ];
    }
}
