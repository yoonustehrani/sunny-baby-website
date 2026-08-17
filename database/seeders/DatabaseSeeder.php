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
        // User::factory(10)->create();

        $this->call(CitySeeder::class);
        $this->call(CategorySeeder::class);
        $this->call(BrandSeeder::class);

        $this->call(FeatureSeeder::class);
        // $this->call(HamkarSeeder::class);
        // $this->call(ProductSeeder::class);
        $this->call(AdminSeeder::class);
        //     $user = new User([
        //         'phone_number' => '09101234567'
        //     ]);
        //     $user->save();
        //     $user->refresh();

        //     $address = $user->addresses()->save(Address::factory()->make());
        // // $shipment = ;
        //     Order::factory()->complete()->state(['user_id' => $user])->create();
        //     Order::factory()->complete()->shipped()->state(['user_id' => $user])->create();
        //     $sho1 = Order::factory()->complete()->processing()->state(['user_id' => $user])->create();
        //     $sho1->shipment()->save(new Shipment([
        //         'address_id' => $address->id,
        //         'carrier_class' => PishtazCarrier::class,
        //         'cost' => 60_000
        //     ]));
        //     Order::factory()->complete()->mutable()->state(['user_id' => $user])->create();
        //     $sho3 = Order::factory()->complete()->mutable()->processing()->state(['user_id' => $user])->create();
        //     $sho3->shipment()->save(new Shipment([
        //         'address_id' => $address->id,
        //         'carrier_class' => PishtazCarrier::class,
        //         'cost' => 60_000
        //     ]));
        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
