<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class DashboardLatestReviews extends TableWidget
{
    use HasWidgetShield;
    
    protected static ?int $sort = 2;
    protected static ?string $heading = 'آخرین نظرات تایید نشده';

    protected static function getWidgetPermission(): ?string
    {
        return 'ViewAny:Review';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Review::query()->latest()->where('is_approved', false))
            ->columns([
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable(),
                TextColumn::make('comment')
                    ->label('نظر')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('تاریخ')
                    ->jalaliDateTime()
                    ->since(),
            ])
            ->recordUrl(null)
            ->recordAction('view')
            ->filters([
                
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                ViewAction::make('view')
                    ->modal()
                    ->schema(fn(Schema $schema) => ReviewResource::infolist($schema))
                    ->iconButton()
                    ->modalFooterActions([
                        Action::make('approve')
                            ->label('تایید نظر')
                            ->color('success')
                            ->icon(Heroicon::Check)
                            ->action(fn(Review $record) => $record->update(['is_approved' => true]))
                    ]),
            ])
            ->searchable(false)
            ->toolbarActions([
                BulkActionGroup::make([
                    //
                ]),
            ]);
    }
}
