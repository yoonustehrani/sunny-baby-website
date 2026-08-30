<?php

namespace Database\Seeders;

use App\CSVReader;
use App\Enums\UserRoleType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class ShieldSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvs = ['permissions', 'roles', 'role_has_permissions'];

        foreach ($csvs as $csvName) {
            $csv = new CSVReader(database_path('seeders/data/shield/' . $csvName . '.csv'), []);
            $data = $csv->read()->getData();
            DB::table($csvName)->insert($data);
        }

        /**
         * @var Collection $admins
         */
        $admins = User::whereRoleType(UserRoleType::ADMIN)->get();

        $role = Role::first();

        $admins->each(function($admin) use ($role) {
            $admin->roles()->attach($role->getKey());
        });
    }
}
