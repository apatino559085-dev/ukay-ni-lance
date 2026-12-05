<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase6PaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\SettingSeeder::class);
        $this->seed(\Database\Seeders\ShippingZoneSeeder::class);
    }

    public function test_online_payment_checkout_redirects_and_never_marks_paid_solely_on_success_url(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 500,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $fakeGateway = new class implements PaymentGatewayInterface
        {
            public string $statusToReturn = 'pending';

            public float $amountToReturn = 595.00;

            public function createCheckoutSession(Order $order): array
            {
                return [
                    'checkout_id' => 'chk_test_123',
                    'redirect_url' => 'https://pg-sandbox.paymaya.com/checkout/chk_test_123',
                ];
            }

            public function verifyWebhookSignature(Request $request): bool
            {
                return true;
            }

            public function fetchPaymentStatus(string $gatewayReference): array
            {
                return [
                    'status' => $this->statusToReturn,
                    'amount' => $this->amountToReturn,
                    'currency' => 'PHP',
                    'reference' => '',
                ];
            }
        };

        $this->app->instance(PaymentGatewayInterface::class, $fakeGateway);

        $this->actingAs(\App\Models\User::factory()->create());
        $this->post(route('cart.add', $product));

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Maya Buyer',
            'customer_phone' => '09171234567',
            'customer_email' => 'buyer@example.com',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Makati',
            'barangay' => 'San Lorenzo',
            'street_address' => '10 Legazpi St',
            'payment_method' => 'maya',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect('https://pg-sandbox.paymaya.com/checkout/chk_test_123');

        $order = Order::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame('chk_test_123', $order->latestPayment->gateway_reference);
        $this->assertSame(0, $product->fresh()->availableStock());

        // Visiting success URL while gateway reports 'pending' must NOT mark order as paid
        $this->get(route('payment.success', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]))->assertRedirect(route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]));

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->order_status);

        // Once gateway confirms 'paid', server verification marks it Paid + Confirmed and commits stock
        $fakeGateway->statusToReturn = 'paid';
        $this->get(route('payment.success', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]));

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->reserved_quantity);
    }

    public function test_webhook_verifies_source_processes_idempotently_and_rejects_amount_mismatch(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 400,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $fakeGateway = new class implements PaymentGatewayInterface
        {
            public bool $allowWebhook = false;

            public string $status = 'paid';

            public float $amount = 495.00;

            public function createCheckoutSession(Order $order): array
            {
                return [
                    'checkout_id' => 'chk_webhook_1',
                    'redirect_url' => 'https://pg-sandbox.paymaya.com/checkout/chk_webhook_1',
                ];
            }

            public function verifyWebhookSignature(Request $request): bool
            {
                return $this->allowWebhook;
            }

            public function fetchPaymentStatus(string $gatewayReference): array
            {
                return [
                    'status' => $this->status,
                    'amount' => $this->amount,
                    'currency' => 'PHP',
                    'reference' => '',
                ];
            }
        };

        $this->app->instance(PaymentGatewayInterface::class, $fakeGateway);

        $this->actingAs(\App\Models\User::factory()->create());
        $this->post(route('cart.add', $product));
        $this->post(route('checkout.store'), [
            'customer_name' => 'Webhook Buyer',
            'customer_phone' => '09171234567',
            'customer_email' => 'wh@example.com',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Quezon City',
            'barangay' => 'Diliman',
            'street_address' => '55 Katipunan Ave',
            'payment_method' => 'maya',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $order = Order::query()->firstOrFail();

        // 1. Unauthorized webhook source -> 403
        $this->postJson(route('webhooks.maya'), [
            'id' => 'evt_001',
            'requestReferenceNumber' => $order->order_number,
            'status' => 'PAYMENT_SUCCESS',
        ])->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // 2. Authorized webhook with amount mismatch -> rejected (422), never marks paid
        $fakeGateway->allowWebhook = true;
        $fakeGateway->amount = 100.00;

        $this->postJson(route('webhooks.maya'), [
            'id' => 'evt_mismatch',
            'requestReferenceNumber' => $order->order_number,
            'status' => 'PAYMENT_SUCCESS',
        ])->assertStatus(422);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // 3. Valid webhook -> 200 processed, order confirmed & paid
        $fakeGateway->amount = 495.00;
        $this->postJson(route('webhooks.maya'), [
            'id' => 'evt_valid_1',
            'requestReferenceNumber' => $order->order_number,
            'status' => 'PAYMENT_SUCCESS',
        ])->assertOk()->assertJson(['status' => 'processed']);

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);

        // 4. Duplicate webhook delivery -> 200 idempotent duplicate
        $this->postJson(route('webhooks.maya'), [
            'id' => 'evt_valid_1',
            'requestReferenceNumber' => $order->order_number,
            'status' => 'PAYMENT_SUCCESS',
        ])->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, WebhookEvent::query()->where('event_id', 'evt_valid_1')->count());
    }

    public function test_failed_online_payment_cancels_order_and_releases_unique_stock(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 600,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $fakeGateway = new class implements PaymentGatewayInterface
        {
            public function createCheckoutSession(Order $order): array
            {
                return [
                    'checkout_id' => 'chk_fail_1',
                    'redirect_url' => 'https://pg-sandbox.paymaya.com/checkout/chk_fail_1',
                ];
            }

            public function verifyWebhookSignature(Request $request): bool
            {
                return true;
            }

            public function fetchPaymentStatus(string $gatewayReference): array
            {
                return [
                    'status' => 'failed',
                    'amount' => 695.00,
                    'currency' => 'PHP',
                    'reference' => '',
                ];
            }
        };

        $this->app->instance(PaymentGatewayInterface::class, $fakeGateway);

        $this->actingAs(\App\Models\User::factory()->create());
        $this->post(route('cart.add', $product));
        $this->post(route('checkout.store'), [
            'customer_name' => 'Fail Buyer',
            'customer_phone' => '09171234567',
            'customer_email' => 'fail@example.com',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Manila',
            'barangay' => 'Ermita',
            'street_address' => '12 Taft Ave',
            'payment_method' => 'maya',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $order = Order::query()->firstOrFail();
        $this->assertSame(0, $product->fresh()->availableStock());

        $this->get(route('payment.failed', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]))->assertRedirect(route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]));

        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
        $this->assertSame(1, $product->fresh()->availableStock());
    }
}
