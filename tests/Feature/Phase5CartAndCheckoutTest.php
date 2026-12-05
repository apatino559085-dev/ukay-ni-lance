<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class Phase5CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\SettingSeeder::class);
        $this->seed(\Database\Seeders\ShippingZoneSeeder::class);
    }

    public function test_cart_operations_and_stale_sold_item_revalidation(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 450,
            'stock_quantity' => 1,
            'is_unique' => true,
            'status' => ProductStatus::Published,
        ]);

        // Add item twice -> unique item capped at 1
        $this->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect(route('cart.index'));
        $this->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('₱450.00');

        // Simulate item selling out before customer checks out
        $product->update(['stock_quantity' => 0]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('was just sold or is no longer available')
            ->assertSee('Your cart is empty');
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 399,
            'stock_quantity' => 1,
            'is_unique' => true,
            'status' => ProductStatus::Published,
        ]);

        $user = User::factory()->create();

        $this->post(route('cart.add', $product))->assertRedirect(route('cart.index'));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_guest_proceed_to_checkout_redirects_to_login_then_returns_to_checkout_after_auth(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 580,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $user = User::factory()->create();

        $this->post(route('cart.add', $product));

        $this->get(route('checkout.show'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'), [])->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/checkout');

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_guest_cod_checkout_calculates_shipping_and_free_shipping_threshold_on_server(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create();
        $cheapItem = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 500,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($customer);
        $this->post(route('cart.add', $cheapItem));

        // Submit checkout with Visayas (₱160 rate) + attempt to tamper shipping_fee/subtotal
        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Juan Dela Cruz',
            'customer_phone' => '09171234567',
            'customer_email' => 'juan@example.com',
            'region' => 'Visayas',
            'province' => 'Cebu',
            'city_or_municipality' => 'Cebu City',
            'barangay' => 'Lahug',
            'street_address' => '101 Salinas Dr',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
            'shipping_fee' => 0,
            'subtotal' => 1,
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]));

        $this->assertEquals(500.00, (float) $order->subtotal);
        $this->assertEquals(160.00, (float) $order->shipping_fee);
        $this->assertEquals(660.00, (float) $order->grand_total);
        $this->assertSame(OrderStatus::Pending, $order->order_status);
        $this->assertSame(PaymentStatus::CodCollectionPending, $order->payment_status);

        // Unauthorized confirmation access without token is blocked for guests/other users
        auth()->logout();
        $this->get(route('checkout.confirmation', ['order' => $order->order_number]))
            ->assertForbidden();

        // With valid token it renders 200
        $this->get(route('checkout.confirmation', ['order' => $order->order_number, 'token' => $order->tracking_token]))
            ->assertOk()
            ->assertSee($order->order_number);

        // Now test free shipping when subtotal >= 3500
        $highValueItem = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 3600,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($customer);
        $this->post(route('cart.add', $highValueItem));
        $this->post(route('checkout.store'), [
            'customer_name' => 'Maria Clara',
            'customer_phone' => '+639181234567',
            'region' => 'Mindanao',
            'province' => 'Davao del Sur',
            'city_or_municipality' => 'Davao City',
            'barangay' => 'Poblacion',
            'street_address' => '88 Roxas Ave',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $freeOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertEquals(0.00, (float) $freeOrder->shipping_fee);
        $this->assertEquals(3600.00, (float) $freeOrder->grand_total);
    }

    public function test_prevents_double_purchase_of_same_unique_item_and_handles_idempotency(): void
    {
        $category = Category::factory()->create();
        $uniqueItem = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 750,
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'is_unique' => true,
            'status' => ProductStatus::Published,
        ]);

        $cartService = app(CartService::class);
        $checkoutService = app(CheckoutService::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $cartA = $cartService->getOrCreateCart($userA);
        $cartB = $cartService->getOrCreateCart($userB);

        $cartService->addItem($uniqueItem, 1, $userA);
        $cartService->addItem($uniqueItem, 1, $userB);

        $payloadA = [
            'customer_name' => 'Buyer A',
            'customer_phone' => '09171111111',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Makati',
            'barangay' => 'Bel-Air',
            'street_address' => '1 Ayala Ave',
            'payment_method' => 'cod',
            'idempotency_key' => 'idem-key-a',
        ];

        $orderA = $checkoutService->placeOrder($cartA, $payloadA, $userA);
        // Re-submitting with exact same idempotency_key returns same order without creating a second one
        $duplicateA = $checkoutService->placeOrder($cartA, $payloadA, $userA);

        $this->assertSame($orderA->id, $duplicateA->id);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $uniqueItem->fresh()->availableStock());

        // Buyer B tries to buy the exact same unique item -> must fail
        $this->expectException(RuntimeException::class);
        $checkoutService->placeOrder($cartB, [
            'customer_name' => 'Buyer B',
            'customer_phone' => '09172222222',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Pasig',
            'barangay' => 'Kapitolyo',
            'street_address' => '2 Shaw Blvd',
            'payment_method' => 'cod',
            'idempotency_key' => 'idem-key-b',
        ], $userB);
    }
}
