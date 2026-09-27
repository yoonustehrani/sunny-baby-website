<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRoleType;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\UserListStats;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Users\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Traits\TranslatableFilamentModelLabels;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Override;
use Spatie\Permission\Models\Role;
use UnitEnum;

class UserResource extends Resource
{
    use TranslatableFilamentModelLabels;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make('مشتریان')
                ->url(static::getUrl('index', [
                    'filters[role_type][value]' => UserRoleType::CUSTOMER->value,
                ]))
                ->group('کاربران')
                ->icon('heroicon-o-user-group'),

            NavigationItem::make('همکاران فروش')
                ->url(static::getUrl('index', [
                    'filters[role_type][value]' => UserRoleType::AFFILIATE->value,
                ]))
                ->group('کاربران')
                ->icon('heroicon-o-briefcase'),

            NavigationItem::make('ادمین‌ها')
                ->url(static::getUrl('index', [
                    'filters[role_type][value]' => UserRoleType::ADMIN->value,
                ]))
                ->group('کاربران')
                ->icon('heroicon-o-shield-check')
                ->visible(fn() => Gate::check('viewAny', Role::class)),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
            ReviewsRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'stats' => UserListStats::route('/stats'),
            'edit' => EditUser::route('/{record}/edit'),
            'view' => ViewUser::route('/{record}'),
        ];
    }
}
