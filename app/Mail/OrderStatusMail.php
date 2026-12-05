<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $eventName,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->eventName) {
            'order_received' => "Order Received: {$this->order->order_number}",
            'order_confirmed' => "Order Confirmed: {$this->order->order_number}",
            'payment_successful' => "Payment Confirmed: {$this->order->order_number}",
            'payment_failed' => "Payment Failed: {$this->order->order_number}",
            'order_processing' => "Order Being Packed: {$this->order->order_number}",
            'order_shipped' => "Order Shipped: {$this->order->order_number}",
            'order_delivered' => "Order Delivered: {$this->order->order_number}",
            'order_cancelled' => "Order Cancelled: {$this->order->order_number}",
            'order_refunded' => "Refund Processed: {$this->order->order_number}",
            default => "Order Update: {$this->order->order_number}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status',
            with: [
                'order' => $this->order->loadMissing(['items', 'shipment']),
                'eventName' => $this->eventName,
                'trackingUrl' => route('orders.track.token', ['token' => $this->order->tracking_token]),
            ],
        );
    }
}
