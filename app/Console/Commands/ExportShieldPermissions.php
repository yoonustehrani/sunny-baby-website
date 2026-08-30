<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ExportShieldPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-shield-permissions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Exports Shield data to csv files';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $roles = Role::all();
        $permissions = Permission::all();

        $arrays = [$roles, $permissions];

        foreach ($arrays as $models) {
            if ($models->count() > 0) {
                $table = $models->first()->getTable();
                $csvKeys = array_keys($models->first()->except(['created_at','updated_at']));
                $csv = implode(',', $csvKeys) . "\n";
                foreach ($models as $model) {
                    $csv .= implode(',', array_values($model->except(['created_at','updated_at']))) . "\n";
                }
                file_put_contents(database_path('seeders/data/shield/' . $table . '.csv'), $csv);
            }
        }

        $role_has_permission = DB::table('role_has_permissions')->get();

        $csvKeys = array_keys((array) $role_has_permission->first());
        $csv = implode(',', $csvKeys) . "\n";

        foreach ($role_has_permission as $item) {
            $csv .= implode(',', array_values((array) $item)) . "\n";
        }
        file_put_contents(database_path('seeders/data/shield/role_has_permissions.csv'), $csv);
    }
}
