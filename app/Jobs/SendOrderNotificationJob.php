<?php

namespace App\Jobs;

use App\Mail\OrderStatusMail;
use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $orderId,
        public readonly string $eventName,
        public readonly int $notificationLogId,
    ) {}

    public function handle(): void
    {
        $order = Order::query()->find($this->orderId);
        $log = NotificationLog::query()->find($this->notificationLogId);

        if (! $order || ! $order->customer_email || ! $log) {
            return;
        }

        try {
            Mail::to($order->customer_email)->send(new OrderStatusMail($order, $this->eventName));

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 500),
            ]);

            throw $e;
        }
    }
}
