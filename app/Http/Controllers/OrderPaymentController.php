<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Facades\Payment;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use function Symfony\Component\Clock\now;

class OrderPaymentController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Order $order)
    {
        if (! $request->gateway) {
            return view('payment.methods', ['order' => $order, 'gateways' => get_payment_gateways()]);
        }
        try {
            $gateway = Payment::getGateway('App\\Services\\Payment\\Gateways\\' . $request->gateway);
        } catch (\Throwable $th) {
            abort(400, 'Invalid Gateway');
        }
        
        if ($order->status !== OrderStatus::PENDING) {
            abort(403);
        }

        $amount = $order->total - $order->total_paid;
        if ($amount == 0) {
            $transaction = $order->transactions()->save(new Transaction([
                'method' => $gateway::class,
                'status' => TransactionStatus::PAID,
                'amount' => 0,
                'paid_at' => now()
            ]));
            $transaction->load('payable', 'user');
            return view('payment.confirmed', compact('transaction'));
        }
        $ps = $gateway::createTransaction($amount, User::find($order->user_id), $order);
        
        return redirect($ps->getTransactionUrl());
    }
}
