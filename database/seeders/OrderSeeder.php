<?php

namespace Database\Seeders;

use App\Enums\{CheckoutType, OrderStatus, OrderType, ProductType, UserRoleType, ShipmentPayType};
use App\Exceptions\ProductStockUnavailable;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Checkout\CheckoutService;
use App\Services\OrderService;
use App\Services\Shipping\PishtazCarrier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;


class OrderSeeder extends Seeder
{
    public array $products;
    public function __construct()
    {
        Product::where('stock', 0)->get()->each(function(Product $p) {
            $p->stock = random_int(1, 6);
        });
        $this->products = Product::where('type', '<>', ProductType::VARIABLE)
            ->availableInStock()
            ->get()
            ->mapWithKeys(fn($p) => [$p->getKey() => $p->available_stock])
            ->toArray();
    }
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $simpleOrders = [];

        $days = 90;
        $start_date = now()->subDays($days);

        for ($i=0; $i < $days + 1; $i++) { 
            $date = $start_date->clone()->addDays($i);
            $orders_count = $i == $days ? 10 : random_int(0, 30);
            for ($j=0; $j < $orders_count; $j++) {
                $simpleOrders[] = [
                    'items' => collect()->times(random_int(1, 7), fn() => $this->getRandomItem())->pluck('quantity', 'product_id')->toArray(),
                    'date' => $date
                ];
            }
        }
        
        try {
            DB::beginTransaction();
            foreach ($simpleOrders as $order) {
                $customer = boolval(random_int(0, 30));
                $user = User::factory()->count(1)->state([
                    'role_type' => $customer ? UserRoleType::CUSTOMER : UserRoleType::AFFILIATE
                ])->createOne();
                $address = $user->addresses()->save(Address::factory()->makeOne());
                $service = OrderService::fromRawItems($order['items'], new Order([
                    'type' => $customer ? OrderType::CUSTOMER_ORDER : OrderType::AFFILIATE_ORDER
                ]));
                $shipment = new Shipment([
                    'address_id' => $address->getKey(),
                    'carrier_class' => PishtazCarrier::class,
                    'cost' => 0,
                    'discount' => 0,
                    'pay_type' => boolval(random_int(0, 10)) ? ShipmentPayType::FREIGHT_FORWARD : ShipmentPayType::FREE,
                ]);
                if ($customer && boolval(random_int(0, 30))) {
                    $service->makeOrderMutable()->markOrderAsFinalized();
                }
                $checkoutService = new CheckoutService();
                $checkoutService->checkout
                    ->setUser($user)
                    ->setCart(cart())
                    ->setType(CheckoutType::DEFAULT)
                    ->setAddress($address)
                    ->setShipment($shipment)
                    ->setDiscounts(collect([]));

                try {
                    $savedOrder = $service->save($checkoutService->checkout);
                    $savedOrder->status = OrderStatus::PROCESSING;
                    $date = $order['date'];
                    $savedOrder->created_at = $date;
                    $savedOrder->updated_at = $date;
                    $savedOrder->total_paid = $savedOrder->total;
                    $savedOrder->save();
                    $savedOrder->items()->update([
                        'is_paid_for' => true,
                        'created_at' => $date,
                        'updated_at' => $date
                    ]);
                } catch (ProductStockUnavailable $th) {
                    continue;
                }
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    protected function getRandomItem()
    {
        $id = $this->getRandomProductId();
        $q = [1,1,1,1,1,1,1,2,2,3,1,1,1,1,1,2];
        shuffle($q);
        shuffle($q);
        $q = $q[0];
        if ($this->products[$id] < $q) {
            $q = $this->products[$id];
        }
        return [
            'product_id' => $id,
            'quantity' => $q,
        ];
    }

    protected function getRandomProductId()
    {
        $keys = array_keys($this->products);
        shuffle($keys);
        $x = $keys[0];
        if ($this->products[$x] < 1) {
            unset($this->products[$x]);
            return $this->getRandomProductId();
        }
        return $x;
    }
}
