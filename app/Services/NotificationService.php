<?php

namespace App\Services;

use App\Jobs\SendOrderNotificationJob;
use App\Models\NotificationLog;
use App\Models\Order;

class NotificationService
{
    public function notifyOrderEvent(Order $order, string $eventName): ?NotificationLog
    {
        if (! $order->customer_email) {
            return null;
        }

        $log = NotificationLog::query()->create([
            'order_id' => $order->id,
            'channel' => 'email',
            'recipient' => $order->customer_email,
            'event_name' => $eventName,
            'status' => 'queued',
        ]);

        SendOrderNotificationJob::dispatch($order->id, $eventName, $log->id);

        return $log;
    }
}
