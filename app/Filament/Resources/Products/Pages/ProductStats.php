<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\ProductOrderTypePieChart;
use App\Filament\Resources\Products\Widgets\ProductSalesChart;
use App\Filament\Resources\Products\Widgets\ProductSalesTotalChart;
use App\Filament\Resources\Products\Widgets\ProductStatsOverview;
use App\Filament\Traits\StatsPageDatesMethods;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class ProductStats extends ViewRecord
{
    use StatsPageDatesMethods;
    
    protected static string $resource = ProductResource::class;

    protected string $view = 'filament.resources.products.pages.product-stats';

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return 'آمار محصول: ' . $this->record->title;
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_if($this->record->type === ProductType::VARIANT, 403);

        // Single array, with dates formatted as strings
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
        ]);
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->form->validate()) {
            return [
                'record' => isset($this->record) ? $this->getRecord() : null,
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
            ];
        }
        return [];
    }

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $this->getDateForm($schema);
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProductStatsOverview::class,
            ProductOrderTypePieChart::class,
            ProductSalesTotalChart::class,
            ProductSalesChart::class
        ];
    }
}