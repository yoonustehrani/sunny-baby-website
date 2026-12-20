<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Filament\Exports\OrderExporter;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Collection;
use Rmsramos\Activitylog\Actions\ActivityLogTimelineTableAction;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('row')
                    ->rowIndex()
                    ->translateLabel()
                    ->toggleable(),
                    // ->getStateUsing(fn ($record, $rowLoop) => $rowLoop->iteration),
                TextColumn::make('tracking_code')
                    ->label('شناسه پیگیری')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('user.phone_number')
                    ->searchable()
                    ->label('Customer')
                    ->translateLabel()
                    ->url(fn ($record) => route(
                        'filament.admin.resources.users.view',
                        $record->user
                    ))
                    ->color('info')
                    ->openUrlInNewTab()
                    ->toggleable(),
                TextColumn::make('status')
                    ->translateLabel()
                    ->badge()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('توسط')
                    ->translateLabel()
                    ->badge()
                    ->toggleable(),
                // CheckboxColumn::make('mutable_until')
                //     ->label('سبد خرید')
                //     ->disabled()
                //     ->getStateUsing(fn(Model $record) => ! is_null($record->mutable_until)),
                // TextColumn::make('subtotal')
                //     ->translateLabel()
                //     ->getStateUsing(fn(Model $record) => format_price($record->subtotal))
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
                // TextColumn::make('total_discount')
                //     ->label('Total Discount')
                //     ->translateLabel()
                //     ->getStateUsing(fn(Model $record) => format_price($record->total_discount))
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total')
                    ->translateLabel()
                    ->formatStateUsing(fn($state) => format_price($state))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('total_paid')
                    ->label('Total Paid')
                    ->translateLabel()
                    ->formatStateUsing(fn($state) => format_price($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                // TextColumn::make('deleted_at')
                //     ->dateTime()
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->translateLabel()
                    ->toggleable(),
                    // ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->translateLabel()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                    // ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')->translateLabel()->options(OrderStatus::class),
                SelectFilter::make('type')->label('توسط')->options(OrderType::class),
                TrashedFilter::make(),
                Filter::make('dates')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('از تاریخ')
                            ->jalali()
                            ->suffixAction(
                                Action::make('remove_start_date')
                                    ->tooltip('پاکسازی')
                                    ->icon(Heroicon::XMark)->color('danger')
                                    ->action(function(Set $set) {
                                        $set('start_date', null);
                                    })
                                    ->hidden(fn(Get $get) => is_null($get('start_date')))
                            ),
                        DatePicker::make('end_date')
                            ->label('تا تاریخ')
                            ->jalali()
                            ->suffixAction(
                                Action::make('remove_end_date')
                                    ->tooltip('پاکسازی')
                                    ->icon(Heroicon::XMark)->color('danger')
                                    ->action(function(Set $set) {
                                        $set('end_date', null);
                                    })
                                    ->hidden(fn(Get $get) => is_null($get('end_date')))
                            ),
                    ])->modifyQueryUsing(function($query, $data) {
                        $query->when($data['start_date'], fn($q) => $q->where('created_at', '>=', $data['start_date']))
                            ->when($data['end_date'], fn($q) => $q->where('created_at', '<=', $data['end_date']));
                    })
                
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                ViewAction::make(),
                Action::make('Invoice')->translateLabel()
                    ->url(fn(Model $record) => route('label.single', ['order' => $record->getKey()]))
                    ->button()
                    ->openUrlInNewTab()
                    ->hidden(fn(Model $record) => !in_array($record->status, [OrderStatus::PACKAGED, OrderStatus::PROCESSING])),
                DeleteAction::make()
                    ->disabled(fn(Model $record) => $record->type !== OrderType::ADMIN_ORDER),
                // ActivityLogTimelineTableAction::make('Activities')
                //     ->label('تغییرات')
                //     ->timelineIconColors([
                //         'created' => 'success',
                //         'updated' => 'warning',
                //         'deleted' => 'danger'
                //     ])
                    // EditAction::make(),
            ])
            ->headerActions([
                ExportAction::make()
                    ->color('primary')
                    ->label('خروجی سفارش‌ها')
                    ->icon(Heroicon::DocumentArrowUp)
                    ->exporter(OrderExporter::class)
                    ->columnMappingColumns(3),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->label('خروجی سفارش‌های انتخاب شده')
                        ->exporter(OrderExporter::class)
                        ->columnMappingColumns(3)
                        ->icon(Heroicon::DocumentArrowUp),
                    BulkAction::make('Group Invoice')
                        ->label('پرینت گروهی فاکتور')
                        ->action(function (Collection $records, \Livewire\Component $livewire) {
                            $url = route('label.bulk', ['orders' => implode(
                                ',', $records->map(fn($r) => $r->getKey())->toArray()
                            )]);
                            $jsCode = "window.open('{$url}', '_blank');";
                            $livewire->js($jsCode);
                            // $this->js($jsCode);
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('changeStatus')
                        ->label('تغییر وضعیت گروهی')
                        ->schema(fn(Collection $records) => [
                            Grid::make(2)->schema([
                                Select::make('status')
                                    ->label('وضعیت جدید')
                                    ->belowContent('وضعیت فعلی' . ': ' . $records->first()?->status->getLabel())
                                    ->options(function () use($records) {
                                        $currentStatus = $records->first()?->status;

                                        $statusOptions = match ($currentStatus) {
                                            OrderStatus::PENDING => [ OrderStatus::PROCESSING, OrderStatus::CANCELLED],
                                            OrderStatus::SUSPENDED => [OrderStatus::PROCESSING],
                                            OrderStatus::PROCESSING => [
                                                OrderStatus::PACKAGED,
                                                OrderStatus::SHIPPED,
                                                OrderStatus::RETURNED,
                                            ],
                                            OrderStatus::PACKAGED => [OrderStatus::SHIPPED],
                                            OrderStatus::CANCELLED => [],
                                            default => null
                                        };
                                        
                                        return is_null($statusOptions)
                                            ? OrderStatus::class
                                            : collect($statusOptions)->mapWithKeys(fn(OrderStatus $x) => [$x->value => $x->getLabel()]);
                                    })
                                    ->required()
                            ])
                        ])
                        ->action(function (Collection $records, array $data): void {
                            if ($records->pluck('status')->unique()->count() > 1) {
                                Notification::make()
                                    ->title('امکان تغییر وضعیت وجود ندارد')
                                    ->body('تمامی موارد انتخاب شده باید دارای وضعیت یکسان باشند.')
                                    ->danger()
                                    ->send();

                                return;
                            }
                            $records->each(function (Model $record) use($data) {
                                $record->update(['status' => $data['status']]);
                            });
                            Notification::make()
                                ->title('تغییر وضعیت انجام شد')
                                ->body($records->count() . ' ' . 'سفارش به "'. OrderStatus::tryFrom($data['status'])?->getTitleFa() . '" تغییر وضعیت داده شد')
                                ->success()
                                ->send();
                        })
                        // ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                    
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
                    // ->link
                    // ->requiresConfirmation()
                    // ->action(fn (Collection $records) => $records->each->forceDelete()),
            ]);
    }
}
