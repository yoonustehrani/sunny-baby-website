<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Database\Eloquent\Collection;
use Rmsramos\Activitylog\Actions\ActivityLogTimelineTableAction;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row')
                    ->rowIndex()
                    ->translateLabel(),
                    // ->getStateUsing(fn ($record, $rowLoop) => $rowLoop->iteration),
                TextColumn::make('tracking_code')
                    ->label('شناسه پیگیری')
                    ->searchable(),
                TextColumn::make('user.phone_number')
                    ->searchable()
                    ->translateLabel()
                    ->url(fn ($record) => route(
                        'filament.admin.resources.users.view',
                        $record->user
                    ))
                    ->openUrlInNewTab(),
                TextColumn::make('status')
                    ->translateLabel()
                    ->badge()
                    ->searchable(),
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
                    ->getStateUsing(fn(Model $record) => format_price($record->total))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_paid')
                    ->label('Total Paid')
                    ->translateLabel()
                    ->getStateUsing(fn(Model $record) => format_price($record->total_paid))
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
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->translateLabel()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('type')
                    ->label('توسط')
                    ->translateLabel()
                    ->badge()
                    // ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')->translateLabel()->options(OrderStatus::class),
                SelectFilter::make('type')->label('توسط')->options(OrderType::class),
                TrashedFilter::make()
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
            ->toolbarActions([
                BulkActionGroup::make([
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
                        // ->icon('heroicon-s-switch-horizontal')
                        ->schema([
                            Select::make('status')
                                ->label('وضعیت جدید')
                                ->options(OrderStatus::class)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(function (Model $record) use($data) {
                                $record->update(['status' => $data['status']]);
                            });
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
