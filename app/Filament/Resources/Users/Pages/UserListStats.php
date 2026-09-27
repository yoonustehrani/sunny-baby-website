<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRoleType;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\General\BuyerBarChart;
use App\Filament\Resources\Users\Widgets\General\UsersOrdersTable;
use App\Filament\Traits\StatsPageDatesMethods;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class UserListStats extends Page
{
    use StatsPageDatesMethods;

    protected static string $resource = UserResource::class;

    protected string $view = 'filament.resources.users.pages.user-list-stats';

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
