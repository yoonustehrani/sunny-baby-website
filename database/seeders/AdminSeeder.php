<?php

namespace Database\Seeders;

use App\Enums\UserRoleType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin_user = new User([
            'name' => 'ادمین',
            'phone_number' => '09150000567',
            'email' => 'admin@sunnybaby.ir',
            'email_verified_at' => now(),
            'password' => Hash::make('hello1234'),
            'role_type' => UserRoleType::ADMIN
        ]);
        $admin_user->save();
        $this->call(ShieldSeeder::class);
    }
}
