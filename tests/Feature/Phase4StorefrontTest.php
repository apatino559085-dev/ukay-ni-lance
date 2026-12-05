<?php

namespace Tests\Feature;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Livewire\Storefront\ProductCatalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_and_policies_render_seeded_storefront(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Free nationwide shipping')
            ->assertSee('Shop All')
            ->assertSee('View Full Catalog');

        $this->get('/policies')
            ->assertOk()
            ->assertSee('Metro Manila (NCR)')
            ->assertSee('Mindanao');
    }

    public function test_livewire_catalog_searches_filters_and_sorts_products(): void
    {
        $tops = Category::factory()->create(['name' => 'Tops', 'slug' => 'tops']);
        $bottoms = Category::factory()->create(['name' => 'Bottoms', 'slug' => 'bottoms']);

        $availableTop = Product::factory()->create([
            'category_id' => $tops->id,
            'sku' => 'UKY-TOP100',
            'name' => 'Vintage Linen Polo',
            'price' => 250,
            'size' => 'M',
            'condition' => ProductCondition::Excellent,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $expensiveBottom = Product::factory()->create([
            'category_id' => $bottoms->id,
            'sku' => 'UKY-BOT200',
            'name' => 'Selvedge Denim Jeans',
            'price' => 850,
            'size' => 'L',
            'condition' => ProductCondition::Good,
            'stock_quantity' => 1,
            'status' => ProductStatus::Published,
        ]);

        $soldTop = Product::factory()->soldOut()->create([
            'category_id' => $tops->id,
            'sku' => 'UKY-SOLD1',
            'name' => 'Sold Out Hoodie',
            'price' => 400,
            'status' => ProductStatus::Published,
        ]);

        $draftTop = Product::factory()->draft()->create([
            'category_id' => $tops->id,
            'sku' => 'UKY-DRAFT1',
            'name' => 'Hidden Draft Tee',
            'status' => ProductStatus::Draft,
        ]);

        $this->get('/shop')->assertOk();

        Livewire::test(ProductCatalog::class)
            ->assertSee($availableTop->name)
            ->assertSee($expensiveBottom->name)
            ->assertDontSee($soldTop->name)
            ->assertDontSee($draftTop->name)
            ->set('search', 'UKY-TOP100')
            ->assertSee($availableTop->name)
            ->assertDontSee($expensiveBottom->name)
            ->set('search', '')
            ->set('category', 'bottoms')
            ->assertSee($expensiveBottom->name)
            ->assertDontSee($availableTop->name)
            ->set('category', '')
            ->set('availability', 'all')
            ->assertSee($soldTop->name)
            ->assertDontSee($draftTop->name);
    }

    public function test_product_detail_hides_drafts_and_blocks_sold_out_purchases(): void
    {
        $category = Category::factory()->create();

        $draft = Product::factory()->draft()->create(['category_id' => $category->id]);
        $sold = Product::factory()->soldOut()->create([
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
        ]);
        $available = Product::factory()->create([
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'stock_quantity' => 1,
        ]);

        $this->get(route('products.show', $draft->slug))->assertNotFound();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('products.show', $draft->slug))->assertOk();

        $this->get(route('products.show', $sold->slug))
            ->assertOk()
            ->assertSee('Sold Out')
            ->assertSee('Unavailable for Purchase');

        $this->post(route('cart.add', $sold))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get(route('products.show', $available->slug))
            ->assertOk()
            ->assertSee($available->sku)
            ->assertSee('Add to Cart');
    }
}
