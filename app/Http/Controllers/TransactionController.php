<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Facades\Payment;
use App\Models\Transaction;
use App\Services\Payment\Gateways\WalletPaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function validate(Request $request, Transaction $transaction) {
        // return $transaction;
        $request->validate([
            'gateway' => 'required|string'
        ]);

        try {
            $gateway = Payment::getGateway('App\\Services\\Payment\\Gateways\\' . $request->gateway);
            $gateway->setTransaction($transaction);
        } catch (\Throwable $th) {
            abort(400, 'Invalid Gateway');
        }

        if ($transaction->status == TransactionStatus::PAID) {
            // return view('payment.confirmed', compact('transaction'));
            $validated = true;
        } else {
            $validated = $gateway->validateTransaction();
            $transaction->refresh();
        }
        $transaction->load('payable', 'user');

        /**
         * @var \App\Models\Order $order
         */
        $order = $transaction->payable;
        if ($validated === true) {
            if (in_array($order->status, [OrderStatus::PENDING, OrderStatus::AWAITING_PAYMENT_CONFIRMATION])) {
                // clearing cart
                cart()->clear();
                try {
                    DB::transaction(function() use($gateway, $order, $transaction) {
                        $order->increment('total_paid', $transaction->amount);
                        $order->update([
                            'status' => $order->is_mutable ? OrderStatus::SUSPENDED : OrderStatus::PROCESSING
                        ]);
                        $transaction->user->changeCredit(-1 * $transaction->amount, $transaction);
                        if ($gateway instanceof WalletPaymentGateway) {
                            $transaction->markAsPaid(); 
                        }
                    });
                } catch (\Throwable $th) {
                    // $transaction->update(['status' => TransactionStatus::PENDING]);
                    throw $th;
                }
            }
            if ($request->query('redirect_back')) {
                return redirect()->back();
            }
            return view('payment.confirmed', compact('transaction'));
        }
        $order->update([
            'status' => OrderStatus::PENDING
        ]);
        return view('payment.failed', compact('transaction'));
    }
}
