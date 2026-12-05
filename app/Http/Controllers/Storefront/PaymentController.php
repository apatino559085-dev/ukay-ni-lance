<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function success(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        try {
            $payment = $this->paymentService->verifyAndSyncOrderPayment($order);

            if ($payment->status === PaymentStatus::Paid) {
                return redirect()->route('checkout.confirmation', [
                    'order' => $order->order_number,
                    'token' => $order->tracking_token,
                ])->with('status', 'Payment confirmed! Thank you for your order.');
            }

            if (in_array($payment->status, [PaymentStatus::Failed, PaymentStatus::Cancelled], true)) {
                return redirect()->route('checkout.confirmation', [
                    'order' => $order->order_number,
                    'token' => $order->tracking_token,
                ])->with('error', 'Payment was not completed and your reservation was released.');
            }
        } catch (RuntimeException $e) {
            return redirect()->route('checkout.confirmation', [
                'order' => $order->order_number,
                'token' => $order->tracking_token,
            ])->with('status', 'Payment is still awaiting server verification.');
        }

        return redirect()->route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ])->with('status', 'Payment is still pending confirmation from Maya.');
    }

    public function failed(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        try {
            $this->paymentService->verifyAndSyncOrderPayment($order);
        } catch (RuntimeException) {
            // Keep existing status if gateway verification is temporarily unreachable
        }

        return redirect()->route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ])->with('error', 'Your online payment failed or expired.');
    }

    public function cancelled(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        try {
            $this->paymentService->verifyAndSyncOrderPayment($order);
        } catch (RuntimeException) {
            // Keep existing status if gateway verification is temporarily unreachable
        }

        return redirect()->route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ])->with('error', 'Payment was cancelled.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $token = (string) $request->query('token', '');
        $validToken = $token !== '' && hash_equals($order->tracking_token, $token);
        $authorizedUser = $request->user() && Gate::forUser($request->user())->allows('view', $order);

        if (! $validToken && ! $authorizedUser) {
            abort(403);
        }
    }
}
