<?php

namespace App\Services;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    public function featuredProducts(int $limit = 8): Collection
    {
        return Product::query()
            ->with(['category', 'primaryImage'])
            ->available()
            ->featured()
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function latestArrivals(int $limit = 8): Collection
    {
        return Product::query()
            ->with(['category', 'primaryImage'])
            ->available()
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function saleProducts(int $limit = 4): Collection
    {
        return Product::query()
            ->with(['category', 'primaryImage'])
            ->available()
            ->whereNotNull('compare_at_price')
            ->whereColumn('compare_at_price', '>', 'price')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function activeCategoriesWithCounts(): Collection
    {
        return Category::query()
            ->active()
            ->withCount(['products as available_products_count' => function (Builder $query): void {
                $query->where('status', ProductStatus::Published->value)
                    ->whereColumn('stock_quantity', '>', 'reserved_quantity');
            }])
            ->get();
    }

    /**
     * @param  array{
     *     search?: string|null,
     *     category?: string|null,
     *     size?: string|null,
     *     condition?: string|null,
     *     min_price?: float|int|string|null,
     *     max_price?: float|int|string|null,
     *     availability?: string|null,
     *     sort?: string|null,
     * }  $filters
     */
    public function filterCatalog(array $filters, int $perPage = 24): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'primaryImage'])
            ->published()
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));

        $availability = $filters['availability'] ?? 'available';
        if ($availability === 'available') {
            $query->whereColumn('stock_quantity', '>', 'reserved_quantity');
        } elseif ($availability === 'sold') {
            $query->whereColumn('stock_quantity', '<=', 'reserved_quantity');
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['category'])) {
            $categorySlug = (string) $filters['category'];
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
        }

        if (! empty($filters['size'])) {
            $query->where('size', (string) $filters['size']);
        }

        if (! empty($filters['condition']) && ProductCondition::tryFrom((string) $filters['condition'])) {
            $query->where('condition', (string) $filters['condition']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price', 'asc')->orderByDesc('id'),
            'price_desc' => $query->orderBy('price', 'desc')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate($perPage);
    }

    public function availableSizes(): \Illuminate\Support\Collection
    {
        return Product::query()
            ->published()
            ->select('size')
            ->distinct()
            ->orderBy('size')
            ->pluck('size');
    }

    public function relatedProducts(Product $product, int $limit = 4): Collection
    {
        return Product::query()
            ->with(['category', 'primaryImage'])
            ->available()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array<string, string>
     */
    public function storeSettings(): array
    {
        $stored = Setting::query()->pluck('value', 'key')->all();

        return [
            'store_name' => $stored['store_name'] ?? config('app.name', 'thrift_topia8000'),
            'store_tagline' => $stored['store_tagline'] ?? 'Curated One-of-One Preloved Finds Shipped Nationwide',
            'free_shipping_threshold' => $stored['free_shipping_threshold'] ?? (string) config('ukay.shipping.free_shipping_threshold', 3500),
            'contact_email' => $stored['contact_email'] ?? 'hello@ukaystore.local',
            'contact_phone' => $stored['contact_phone'] ?? '+63 917 123 4567',
            'store_address' => $stored['store_address'] ?? 'Quezon City, Metro Manila, Philippines',
            'instagram_url' => $stored['instagram_url'] ?? 'https://instagram.com',
            'facebook_url' => $stored['facebook_url'] ?? 'https://facebook.com',
            'tiktok_url' => $stored['tiktok_url'] ?? 'https://tiktok.com',
            'store_policy_summary' => $stored['store_policy_summary'] ?? 'All ukay-ukay items are preloved, washed, and one-of-one unless stated otherwise.',
        ];
    }
}
