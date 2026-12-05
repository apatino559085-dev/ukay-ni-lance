<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Phase3AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_blocks_customers_and_renders_for_admin(): void
    {
        $this->seed();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->admin()->create();

        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->actingAs($admin)->get('/admin/shipping-zones')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/sales-reports')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        $this->actingAs($admin)
            ->post('/admin/logout')
            ->assertRedirect('/');

        $this->assertGuest();
        $this->get('/admin/login')->assertNotFound();
    }

    public function test_order_service_enforces_valid_transitions_and_records_shipment_and_cod(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'status' => ProductStatus::Published,
        ]);

        $order = Order::query()->create([
            'order_number' => 'UKY-ORD-1001',
            'tracking_token' => bin2hex(random_bytes(16)),
            'customer_name' => 'Maria Santos',
            'customer_phone' => '09171234567',
            'shipping_address_snapshot' => [
                'region' => 'NCR',
                'province' => 'Metro Manila',
                'city_or_municipality' => 'Quezon City',
                'barangay' => 'Diliman',
                'street_address' => '123 Commonwealth Ave',
            ],
            'subtotal' => 450,
            'shipping_fee' => 95,
            'discount_total' => 0,
            'grand_total' => 545,
            'payment_method' => 'cod',
            'payment_status' => PaymentStatus::CodCollectionPending,
            'order_status' => OrderStatus::Pending,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku_snapshot' => $product->sku,
            'product_name_snapshot' => $product->name,
            'size_snapshot' => $product->size,
            'quantity' => 1,
            'unit_price' => 450,
            'line_total' => 450,
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'payment_gateway' => 'cod',
            'payment_method' => 'cod',
            'amount' => 545,
            'currency' => 'PHP',
            'status' => PaymentStatus::CodCollectionPending,
        ]);

        app(InventoryService::class)->reserveItems([['product_id' => $product->id, 'quantity' => 1]], $order);
        $this->assertSame(0, $product->fresh()->availableStock());

        $orderService = app(OrderService::class);

        $this->expectException(InvalidArgumentException::class);
        $orderService->transitionStatus($order, OrderStatus::Delivered, 'Invalid skip', $admin);
    }

    public function test_order_service_commits_stock_on_confirm_ships_delivers_and_collects_cod(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'status' => ProductStatus::Published,
        ]);

        $order = Order::query()->create([
            'order_number' => 'UKY-ORD-1002',
            'tracking_token' => bin2hex(random_bytes(16)),
            'customer_name' => 'Jose Rizal',
            'customer_phone' => '09181234567',
            'shipping_address_snapshot' => ['region' => 'Luzon'],
            'subtotal' => 300,
            'shipping_fee' => 120,
            'discount_total' => 0,
            'grand_total' => 420,
            'payment_method' => 'cod',
            'payment_status' => PaymentStatus::CodCollectionPending,
            'order_status' => OrderStatus::Pending,
        ]);

        Payment::query()->create([
            'order_id' => $order->id,
            'payment_gateway' => 'cod',
            'payment_method' => 'cod',
            'amount' => 420,
            'currency' => 'PHP',
            'status' => PaymentStatus::CodCollectionPending,
        ]);

        app(InventoryService::class)->reserveItems([['product_id' => $product->id, 'quantity' => 1]], $order);

        $orderService = app(OrderService::class);
        $order = $orderService->transitionStatus($order, OrderStatus::Confirmed, 'Confirmed', $admin);
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->reserved_quantity);

        $order = $orderService->transitionStatus($order, OrderStatus::Processing, 'Packed', $admin);
        $order = $orderService->recordShipmentAndShip($order, 'J&T Express', 'JT-998877', 'Dispatched', $admin);
        $this->assertSame(OrderStatus::Shipped, $order->order_status);
        $this->assertSame('JT-998877', $order->shipment->tracking_number);

        $order = $orderService->transitionStatus($order, OrderStatus::Delivered, 'Received', $admin);
        $this->assertSame(PaymentStatus::CodCollectionPending, $order->payment_status);

        $order = $orderService->markCodCollected($order, 'Remitted by J&T', $admin);
        $this->assertSame(PaymentStatus::CodCollected, $order->payment_status);
        $this->assertTrue(AuditLog::query()->where('action', 'order.cod_collected')->exists());
    }

    public function test_cancelling_order_restores_unique_stock_once(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'is_unique' => true,
            'status' => ProductStatus::Published,
        ]);

        $order = Order::query()->create([
            'order_number' => 'UKY-ORD-1003',
            'tracking_token' => bin2hex(random_bytes(16)),
            'customer_name' => 'Ana Reyes',
            'customer_phone' => '09191234567',
            'shipping_address_snapshot' => ['region' => 'NCR'],
            'subtotal' => 250,
            'shipping_fee' => 95,
            'discount_total' => 0,
            'grand_total' => 345,
            'payment_method' => 'cod',
            'payment_status' => PaymentStatus::CodCollectionPending,
            'order_status' => OrderStatus::Pending,
        ]);

        app(InventoryService::class)->reserveItems([['product_id' => $product->id, 'quantity' => 1]], $order);
        $orderService = app(OrderService::class);
        $order = $orderService->transitionStatus($order, OrderStatus::Confirmed, 'Confirmed', $admin);
        $this->assertSame(0, $product->fresh()->stock_quantity);

        $order = $orderService->transitionStatus($order, OrderStatus::Cancelled, 'Customer cancelled', $admin);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->reserved_quantity);
        $this->assertSame(PaymentStatus::Cancelled, $order->payment_status);
    }

    public function test_selecting_others_category_creates_and_assigns_custom_category(): void
    {
        $others = Category::query()->create([
            'name' => 'Others',
            'slug' => 'others',
            'is_active' => true,
            'sort_order' => 9,
        ]);

        $resolved = \App\Filament\Resources\Products\Schemas\ProductForm::resolveCustomCategory([
            'category_id' => $others->id,
            'custom_category_name' => 'SHIRT',
            'name' => 'Vintage Band Tee',
        ]);

        $this->assertArrayNotHasKey('custom_category_name', $resolved);
        $this->assertNotSame($others->id, $resolved['category_id']);

        $createdCategory = Category::query()->findOrFail($resolved['category_id']);
        $this->assertSame('SHIRT', $createdCategory->name);
        $this->assertSame('shirt', $createdCategory->slug);
        $this->assertTrue($createdCategory->is_active);
    }
}
