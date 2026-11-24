<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Pages\Analytics\UsersStats;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        $params = [];
        $defaultRoleType = request('filters.role_type.value');
        if ($defaultRoleType) {
            $params['role_type'] = $defaultRoleType;
        }
        return [
            CreateAction::make(),
            Action::make('stats')
                ->label('آمار خریداران')
                ->color('gray')
                ->url(fn() => UsersStats::getUrl($params)),
        ];
    }
}
