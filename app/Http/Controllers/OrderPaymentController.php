<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\ZarinpalGateway;
use App\Services\PaymentService;
use Illuminate\Http\Request;

use function Symfony\Component\Clock\now;

class OrderPaymentController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Order $order)
    {
        $request->validate([
            'gateway' => 'required|string'
        ]);
        $gateway = match ($request->gateway) {
            'zp' => ZarinpalGateway::class,
        };
        if (! $gateway) {
            abort(400, 'Invalid Gateway');
        }
        if ($order->status !== OrderStatus::PENDING) {
            abort(403);
        }
        $amount = $order->total - $order->total_paid;
        if ($amount == 0) {
            $transaction = $order->transactions()->save(new Transaction([
                'method' => ZarinpalGateway::class,
                'status' => TransactionStatus::PAID,
                'amount' => 0,
                'paid_at' => now()
            ]));
            $transaction->load('payable', 'user');
            return view('payment.confirmed', compact('transaction'));
        }
        $ps = (new PaymentService($gateway))->getGateway()::createTransaction($amount, User::find($order->user_id), $order);
        return redirect($ps->getTransactionUrl());
    }
}
