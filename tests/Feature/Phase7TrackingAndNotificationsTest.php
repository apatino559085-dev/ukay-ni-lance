<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ShipmentStatus;
use App\Mail\OrderStatusMail;
use App\Models\Address;
use App\Models\Category;
use App\Models\InventoryReservation;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase7TrackingAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\SettingSeeder::class);
        $this->seed(\Database\Seeders\ShippingZoneSeeder::class);
    }

    public function test_order_tracking_lookup_verifies_phone_and_masks_guest_view(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $order = Order::query()->create([
            'order_number' => 'UKY-20261205-TRACK1',
            'tracking_token' => bin2hex(random_bytes(24)),
            'user_id' => $owner->id,
            'customer_name' => 'Carlo Mendoza',
            'customer_email' => 'carlo@example.com',
            'customer_phone' => '09171234567',
            'shipping_address_snapshot' => [
                'region' => 'NCR',
                'province' => 'Metro Manila',
                'city_or_municipality' => 'Pasig',
                'barangay' => 'Kapitolyo',
                'street_address' => '99 Secret Street Apt 4B',
            ],
            'subtotal' => 500,
            'shipping_fee' => 95,
            'discount_total' => 0,
            'grand_total' => 595,
            'payment_method' => 'cod',
            'payment_status' => PaymentStatus::CodCollectionPending,
            'order_status' => OrderStatus::Pending,
        ]);

        // Wrong phone fails without leaking order
        $this->post(route('orders.track.lookup'), [
            'order_number' => $order->order_number,
            'customer_phone' => '09179999999',
        ])->assertRedirect()->assertSessionHas('error');

        // Matching phone (even in +639 format) redirects to tracking page
        $this->post(route('orders.track.lookup'), [
            'order_number' => $order->order_number,
            'customer_phone' => '+639171234567',
        ])->assertRedirect(route('orders.track.token', ['token' => $order->tracking_token]));

        // Guest tracking masks exact street address & phone
        $this->get(route('orders.track.token', ['token' => $order->tracking_token]))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('0917****567')
            ->assertDontSee('99 Secret Street Apt 4B');

        // Owner sees unmasked details in account order page, stranger gets 403
        $this->actingAs($stranger)->get(route('account.orders.show', $order))->assertForbidden();
        $this->actingAs($owner)
            ->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSee('99 Secret Street Apt 4B');
    }

    public function test_customer_address_crud_is_scoped_to_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('account.addresses.store'), [
                'recipient_name' => 'Owner Home',
                'phone' => '09171234567',
                'region' => 'NCR',
                'province' => 'Metro Manila',
                'city_or_municipality' => 'Taguig',
                'barangay' => 'Fort Bonifacio',
                'street_address' => '5 High Street',
            ])
            ->assertRedirect(route('dashboard'));

        $address = Address::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertTrue($address->is_default);

        $this->actingAs($other)
            ->delete(route('account.addresses.destroy', $address))
            ->assertForbidden();
    }

    public function test_notifications_and_shipment_transitions_work_end_to_end(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 450,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $customer = User::factory()->create();
        $this->actingAs($customer);
        $this->post(route('cart.add', $product));
        $this->post(route('checkout.store'), [
            'customer_name' => 'Email Customer',
            'customer_phone' => '09171234567',
            'customer_email' => 'notify@example.com',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Manila',
            'barangay' => 'Malate',
            'street_address' => '22 Mabini St',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $order = Order::query()->firstOrFail();
        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => $m->eventName === 'order_received');

        $orderService = app(OrderService::class);
        $order = $orderService->transitionStatus($order, OrderStatus::Confirmed, 'Confirmed', $admin);
        $order = $orderService->transitionStatus($order, OrderStatus::Processing, 'Packed', $admin);
        $order = $orderService->recordShipmentAndShip($order, 'LBC Express', 'LBC-123456', 'Dispatched', $admin);

        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => $m->eventName === 'order_shipped');

        $order = $orderService->updateShipmentStatus($order, ShipmentStatus::OutForDelivery, 'Rider en route', $admin);
        $order = $orderService->updateShipmentStatus($order, ShipmentStatus::Delivered, 'Signed by buyer', $admin);

        $this->assertSame(ShipmentStatus::Delivered, $order->shipment->shipment_status);
        $this->assertSame(OrderStatus::Delivered, $order->order_status);
        $this->assertTrue(NotificationLog::query()->where('order_id', $order->id)->where('status', 'sent')->exists());
    }

    public function test_release_expired_reservations_command_frees_abandoned_stock(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'reserved_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        InventoryReservation::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'status' => 'active',
            'expires_at' => now()->subMinutes(5),
        ]);

        $this->artisan('ukay:release-expired-reservations')->assertExitCode(0);

        $this->assertSame(1, $product->fresh()->availableStock());
        $this->assertSame('expired', InventoryReservation::query()->firstOrFail()->status);
    }
}
