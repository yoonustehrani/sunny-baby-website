<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\UserRoleType;
use App\Models\Order;
use App\Models\SmsReminderLog;
use App\Notifications\PayForYourOrder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckForPendingOrders implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $pending_orders = Order::whereStatus(OrderStatus::PENDING)
            ->whereBetween('updated_at', [
                now()->subMinutes(30),
                now()->subMinutes(15)
            ])
            ->whereDoesntHave('sms_reminder_log', function ($query) {
                $query->where('segment', 'pending-orders');
            })
            ->with('user')
            ->limit(10)
            ->unique('user_id')
            ->get();
        
        foreach ($pending_orders as $order) {
            if ($order->user->type !== UserRoleType::ADMIN) {
                $order->user->notify(new PayForYourOrder());
                $log = new SmsReminderLog([
                    'remindable_type' => Order::class,
                    'remindable_id' => $order->getKey(),
                    'segment' => 'pending-orders',
                    'sent_at' => null
                ]);
                $log->save();
            }
        }
    }
}
