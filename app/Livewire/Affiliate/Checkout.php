<?php

namespace App\Livewire\Affiliate;

use App\Livewire\Forms\AffiliateCheckoutForm;
use App\Models\User;
use App\Services\Checkout\CheckoutService;
use App\Traits\SupportForDiscounts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.affiliate')]
class Checkout extends Component
{
    use WithPagination, SupportForDiscounts;

    public AffiliateCheckoutForm $form;

    public function mount()
    {
        if (! isset($this->form->discounts)) {
            $this->form->discounts = collect([]);
        }
        $this->applyAutoDiscounts();
    }

    #[On('select.option.province')]
    public function provinceSelected(int $id)
    {
        $this->form->provinceId = $id;
    }

    #[On('unselect.option.province')]
    public function provinceUnselected()
    {
        $this->form->provinceId = null;
        $this->cityUnselected();
    }

    #[On('select.option.city')]
    public function citySelected(int $id)
    {
        $this->form->cityId = $id;
        $this->form->carrier_class = '';
    }

    #[On('unselect.option.city')]
    public function cityUnselected()
    {
        $this->form->cityId = null;
        $this->form->carrier_class = '';
    }

    public function setSelectedAddress(int $addressId)
    {
        if ($this->form->selectedAddress?->id === $addressId) {
            $this->form->selectedAddress = null;
            return;
        }
        $address = $this->getUser()->addresses()->findOrFail($addressId);
        $this->form->selectedAddress = $address;
    }

    protected function getUser(): User
    {
        $user = Auth::user();

        if (! $user) $this->redirect(route('affiliate.login'));

        return $user;
    }

    public function submit()
    {
        $this->form->validate();

        $user = $this->getUser();
        

        $checkoutService = $this->getCheckoutService();
        $checkout = $checkoutService->checkout->setUser($user);

        try {
            DB::beginTransaction();

            $orderService = $checkoutService->process();
            $orderService->setOrderNotes($this->form->note);
            // Saving the order (+ items and shipment)
            $order = $orderService->save($checkout);

            DB::commit();
            $gateway = array_last(explode('\\', $this->form->payment_gateway));
            $this->form->reset();

            try {
                $this->redirectRoute('orders.pay', ['order' => $order->getKey(), 'gateway' => $gateway]);
            } catch (\Throwable $th) {
                $this->redirectRoute('affiliate.orders.index');
            }
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function getCheckoutService()
    {
        $checkoutService = new CheckoutService();
        $checkoutService->checkout
            ->setCart(affiliate_cart())
            ->setType($this->form->checkout_type)
            ->setMutableOrderId($this->form->mutable_order_id)
            ->setFinalize($this->form->finalize)
            ->setAddress($this->form->getAddress())
            ->setDiscounts($this->form->discounts);

        if ($this->form->carrier_class) {
            $checkoutService->checkout->setCarrierClass($this->form->carrier_class);
        }
        return $checkoutService;
    }

    public function render()
    {
        $checkoutService = $this->getCheckoutService();    

        return view('livewire.affiliate.checkout', array_merge(
            $checkoutService->checkout->getData(), 
            [
                'active_carriers' => $checkoutService->getActiveCarriers(),
                'address_required' => $checkoutService->isAddressRequired(),
                'current_carrier' => $checkoutService->checkout->getCurrentCarrier(),
                'total_weight' => $checkoutService->checkout->getOrderTotalWeight(),
                'addresses' => $this->getUser()->addresses()->with('city.province')->paginate(10)
            ]
        ))->title(__('Checkout'));
    }
}
