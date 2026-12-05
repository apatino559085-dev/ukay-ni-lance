<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function maya(Request $request): JsonResponse
    {
        try {
            $result = $this->paymentService->handleWebhook($request, 'maya');

            return response()->json($result, 200);
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [403, 422], true) ? $e->getCode() : 422;

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $status);
        }
    }
}
