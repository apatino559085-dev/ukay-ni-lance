<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class SystemUpdateRequirementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_and_login_pages_show_login_and_register_links_and_auth_redirects_by_role(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('login'))
            ->assertSee(route('register'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'));

        $admin = User::query()->where('email', 'admin@ukay.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@ukay.test')->firstOrFail();
        $customer = User::query()->where('email', 'customer@ukay.test')->firstOrFail();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->post('/logout');

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->post('/logout');

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_staff_can_only_view_stocks_and_cannot_access_admin_pages_or_product_mutations(): void
    {
        $admin = User::query()->where('email', 'admin@ukay.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@ukay.test')->firstOrFail();
        $product = Product::query()->firstOrFail();

        // Admin has full access including staff management & product mutations
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $this->actingAs($admin)->get("/admin/products/{$product->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/shipping-zones')->assertOk();
        $this->actingAs($admin)->get('/admin/sales-reports')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        $this->assertTrue($admin->can('create', Product::class));
        $this->assertTrue($admin->can('update', $product));
        $this->assertTrue($admin->can('delete', $product));

        // Reset session before switching authenticated user in the same test
        $this->flushSession();

        // Staff can ONLY view dashboard & product stock pages
        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/products')->assertOk();
        $this->actingAs($staff)->get("/admin/products/{$product->id}")->assertOk();

        // Staff is strictly blocked at backend/routes on all admin-only URLs and product add/edit/delete
        $this->actingAs($staff)->get('/admin/products/create')->assertForbidden();
        $this->actingAs($staff)->get("/admin/products/{$product->id}/edit")->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();
        $this->actingAs($staff)->get('/admin/orders')->assertForbidden();
        $this->actingAs($staff)->get('/admin/shipping-zones')->assertForbidden();
        $this->actingAs($staff)->get('/admin/settings')->assertForbidden();
        $this->actingAs($staff)->get('/admin/sales-reports')->assertForbidden();
        $this->actingAs($staff)->get('/admin/audit-logs')->assertForbidden();

        $this->assertFalse($staff->can('create', Product::class));
        $this->assertFalse($staff->can('update', $product));
        $this->assertFalse($staff->can('delete', $product));
    }

    public function test_modes_of_payment_tendered_change_and_reports_are_accurate(): void
    {
        $admin = User::query()->where('email', 'admin@ukay.test')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $gcashProduct = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 450,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $customer = User::factory()->create();
        $this->actingAs($customer);

        // 1. Place GCash order with reference number
        $this->post(route('cart.add', $gcashProduct));
        $this->post(route('checkout.store'), [
            'customer_name' => 'GCash Customer',
            'customer_phone' => '09171234567',
            'customer_email' => 'gcash@example.com',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Makati',
            'barangay' => 'Poblacion',
            'street_address' => '5 Kalayaan Ave',
            'payment_method' => 'gcash',
            'payment_reference' => 'GCASH-998811',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $gcashOrder = Order::query()->where('payment_method', 'gcash')->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $gcashOrder->payment_status);
        $this->assertSame('GCASH-998811', $gcashOrder->latestPayment->gateway_reference);
        $this->assertSame('GCash', $gcashOrder->paymentMethodLabel());

        $orderService = app(OrderService::class);
        $orderService->verifyManualPayment($gcashOrder, 'GCASH-998811', 545.00, 'Verified in GCash app', $admin);
        $gcashOrder->refresh();

        $this->assertSame(PaymentStatus::Paid, $gcashOrder->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $gcashOrder->order_status);
        $this->assertEquals(545.00, (float) $gcashOrder->latestPayment->amount_tendered);
        $this->assertEquals(0.00, (float) $gcashOrder->latestPayment->change_amount);

        // 2. Place COD order & verify cash tendered + change calculation
        $codProduct = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 500,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $this->post(route('cart.add', $codProduct));
        $this->post(route('checkout.store'), [
            'customer_name' => 'COD Buyer',
            'customer_phone' => '09181234567',
            'region' => 'NCR',
            'province' => 'Metro Manila',
            'city_or_municipality' => 'Quezon City',
            'barangay' => 'Diliman',
            'street_address' => '100 UP Ave',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $codOrder = Order::query()->where('payment_method', 'cod')->latest('id')->firstOrFail();
        $this->assertEquals(595.00, (float) $codOrder->grand_total);

        // Underpayment must be rejected
        try {
            $orderService->markCodCollected($codOrder, 'Short', $admin, 500.00);
            $this->fail('Expected InvalidArgumentException for underpayment.');
        } catch (InvalidArgumentException) {
            // Expected
        }

        // Tender ₱1,000.00 for ₱595.00 -> ₱405.00 change
        $orderService->markCodCollected($codOrder, 'Paid ₱1,000 bill', $admin, 1000.00);
        $codPayment = $codOrder->fresh()->latestPayment;

        $this->assertSame(PaymentStatus::CodCollected, $codPayment->status);
        $this->assertEquals(1000.00, (float) $codPayment->amount_tendered);
        $this->assertEquals(405.00, (float) $codPayment->change_amount);

        // Reports reflect both payment modes accurately
        $this->actingAs($admin)
            ->get('/admin/sales-reports')
            ->assertOk()
            ->assertSee('GCash')
            ->assertSee('Cash on Delivery (Cash)')
            ->assertSee('₱405.00');
    }
}
