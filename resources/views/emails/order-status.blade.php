<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Update — {{ $order->order_number }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1c1917; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="margin-bottom: 8px;">Order Update: {{ $order->order_number }}</h2>
    <p>Hi {{ $order->customer_name }},</p>

    <p>
        Your order status is now <strong>{{ $order->order_status->label() }}</strong>
        (Payment: <strong>{{ $order->payment_status->label() }}</strong>).
    </p>

    @if ($order->shipment && $order->shipment->tracking_number)
        <div style="background: #f5f5f4; padding: 12px 16px; border-radius: 8px; margin: 16px 0;">
            <p style="margin: 0;"><strong>Courier:</strong> {{ $order->shipment->courier_name }}</p>
            <p style="margin: 4px 0 0;"><strong>Tracking Number:</strong> {{ $order->shipment->tracking_number }}</p>
            <p style="margin: 4px 0 0;"><strong>Shipment Status:</strong> {{ $order->shipment->shipment_status->label() }}</p>
        </div>
    @endif

    <p><strong>Items:</strong></p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->product_name_snapshot }} ({{ $item->sku_snapshot }}) &times; {{ $item->quantity }} — ₱{{ number_format((float) $item->line_total, 2) }}</li>
        @endforeach
    </ul>

    <p><strong>Grand Total:</strong> ₱{{ number_format((float) $order->grand_total, 2) }}</p>

    <p style="margin-top: 20px;">
        <a href="{{ $trackingUrl }}" style="display: inline-block; background: #1c1917; color: #ffffff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold;">
            Track Your Order
        </a>
    </p>

    <p style="font-size: 12px; color: #78716c; margin-top: 24px;">
        Thank you for shopping secondhand with {{ config('app.name') }}.
    </p>
</body>
</html>
