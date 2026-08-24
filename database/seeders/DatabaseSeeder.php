<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CitySeeder::class);
        $this->call(CategorySeeder::class);
        $this->call(BrandSeeder::class);
        $this->call(FeatureSeeder::class);
        $this->call(HamkarSeeder::class);
        $this->call(ProductSeeder::class);
        $this->call(AdminSeeder::class);
    }
}
