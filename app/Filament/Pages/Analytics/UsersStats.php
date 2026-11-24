<?php

namespace App\Filament\Pages\Analytics;

use App\Enums\UserRoleType;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\General\BuyerBarChart;
use App\Filament\Resources\Users\Widgets\General\UsersOrdersTable;
use App\Filament\Traits\StatsPageDatesMethods;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Override;
use UnitEnum;

class UsersStats extends Page
{
    use StatsPageDatesMethods;

    protected string $view = 'filament.pages.analytics.users-stats';

    protected static ?string $navigationLabel = 'آمار خریداران';

    protected static string|UnitEnum|null $navigationGroup = 'تجزیه و تحلیل';

    protected static ?string $title = 'آمار خریداران';

    public function mount(): void
    {
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
            'role_types' => [request('role_type', null)]
        ]);
    }

    #[Override]
    protected function getFooterWidgets(): array
    {
        return [
            UsersOrdersTable::class,
            BuyerBarChart::class,
        ];
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->form->validate()) {
            return [
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
                'role_types' => $this->data['role_types'] ?? null
            ];
        }
        return [];
    }

    public function form(Schema $schema): Schema
    {
        return $this->getDateForm($schema, [
            Select::make('role_types')
                ->options(UserRoleType::class)
                ->multiple()
                ->label('نقش کاربر')
                ->live()
                ->reactive()
        ]);
    }

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return 'آمار خریداران';
    }
}
