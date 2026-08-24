<?php

namespace App\Livewire;

use App\BankDetector;
use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Traits\LivewireAlerts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class CardPaymentForm extends Component
{
    use WithFileUploads, LivewireAlerts;

    public $image;

    public Transaction $transaction;

    public function mount(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            abort(403);
        }
        if ($transaction->status === TransactionStatus::PAID) {
            $this->redirectRoute('user-account.orders.show', ['orderId' => $transaction->payable_id]);
        }
        $this->transaction = $transaction;
    }

    // #[Validate('required|numeric|size:16')]
    // public string $cardNumber = '';

    // #[Validate('required|string|min:4')]
    // public string $refCode = '';

    // #[Validate('required|datetime|before:now')]
    // public ?Carbon $paymentDateTime = null;
    
    // public function setCard(string $cardNumber)
    // {
    //     $this->cardNumber = $cardNumber;
    // }

    public function saveImage()
    {
        $this->validate([
            'image' => 'required|image|max:2048',
        ]);

        $path = $this->image->store('images/receipts', 'public');

        try {
            DB::beginTransaction();
            $this->transaction->addToMeta('receipt_url', asset('storage/'. $path));
            $this->transaction->fill([
                'status' => TransactionStatus::AWAITING_CONFIRMATION
            ]);
            $this->transaction->save();
            $this->transaction->payable->update([
                'status' => OrderStatus::AWAITING_PAYMENT_CONFIRMATION
            ]);
            DB::commit();
            $this->alert('فیش واریزی با موفقیت ثبت شد', 'success');
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->alert('خطایی رخ داد', 'error');
        }
    }

    // public function submit()
    // {
    //     dd($this->cardNumber);
    // }

    public function render()
    {
        $bankDetector = new BankDetector();
        $cards = collect([
            [
                'card_number' => '5041721226929595',
                'card_name' => 'احسان پورعلی'
            ],
            [
                'card_number' => '6104338677472280',
                'card_name' => 'احسان پورعلی'
            ]
        ])->map(function ($x) use ($bankDetector) {
            $x['bank'] = $bankDetector->getBankByCardNumber($x['card_number']);
            return $x;
        })->toArray();

        return view('livewire.card-payment-form', compact('cards'))
            ->title('ثبت اطلاعات واریزی');
    }
}
