<?php

namespace App\Contracts;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Create a hosted checkout session for an existing pending order.
     *
     * @return array{checkout_id: string, redirect_url: string, raw_response?: array<string, mixed>}
     */
    public function createCheckoutSession(Order $order): array;

    /**
     * Verify webhook authenticity from signature headers/IP allowlist according to provider docs.
     */
    public function verifyWebhookSignature(Request $request): bool;

    /**
     * Retrieve current payment status directly from provider API for server-side verification.
     *
     * @return array{status: string, amount: float, currency: string, reference: string}
     */
    public function fetchPaymentStatus(string $gatewayReference): array;
}
