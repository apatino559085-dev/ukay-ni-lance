<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase2DatabaseAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_admin_categories_zones_and_products(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@ukay.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->canAccessAdmin());

        $customer = User::query()->where('email', 'customer@ukay.test')->first();
        $this->assertNotNull($customer);
        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->canAccessAdmin());

        $this->assertSame(10, Category::query()->count());
        $this->assertSame(4, ShippingZone::query()->count());
        $this->assertSame(50, Product::query()->count());
        $this->assertSame(45, Product::query()->available()->count());
    }

    public function test_registration_cannot_mass_assign_admin_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertFalse($user->canAccessAdmin());
    }

    public function test_admin_middleware_blocks_customers_and_allows_admin(): void
    {
        Route::middleware(['web', 'auth', EnsureUserIsAdmin::class])
            ->get('/_test-admin-only', fn () => response('ok'));

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->admin()->create();

        $this->get('/_test-admin-only')->assertRedirect(route('login'));
        $this->actingAs($customer)->get('/_test-admin-only')->assertForbidden();
        $this->actingAs($admin)->get('/_test-admin-only')->assertOk();
    }

    public function test_order_policy_prevents_unauthorized_customers_from_viewing_other_orders(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $order = Order::query()->create([
            'order_number' => 'UKY-ORD-TEST01',
            'tracking_token' => bin2hex(random_bytes(16)),
            'user_id' => $owner->id,
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '09171234567',
            'shipping_address_snapshot' => ['region' => 'NCR'],
            'subtotal' => 350,
            'shipping_fee' => 95,
            'discount_total' => 0,
            'grand_total' => 445,
            'payment_method' => 'cod',
            'payment_status' => 'cod_collection_pending',
            'order_status' => OrderStatus::Pending,
        ]);

        $this->assertTrue($owner->can('view', $order));
        $this->assertFalse($stranger->can('view', $order));
        $this->assertTrue($admin->can('view', $order));
    }

    public function test_unique_product_enforces_max_orderable_quantity_of_one(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'is_unique' => true,
            'status' => ProductStatus::Published,
        ]);

        $this->assertTrue($product->isPurchasable());
        $this->assertSame(1, $product->maxOrderableQuantity());

        $product->update(['reserved_quantity' => 1]);
        $this->assertFalse($product->isPurchasable());
        $this->assertSame(0, $product->maxOrderableQuantity());
    }
}
