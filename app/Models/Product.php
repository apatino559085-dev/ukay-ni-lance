<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'slug',
        'description',
        'price',
        'compare_at_price',
        'cost_price',
        'brand',
        'size',
        'condition',
        'flaws_notes',
        'measurements',
        'stock_quantity',
        'reserved_quantity',
        'is_unique',
        'is_featured',
        'status',
    ];

    protected $hidden = [
        'cost_price',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (blank($product->sku)) {
                $product->sku = 'UKY-'.strtoupper(Str::random(6));
            }

            if (blank($product->slug)) {
                $product->slug = Str::slug($product->name ?: 'product').'-'.strtolower(Str::random(4));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'measurements' => 'array',
            'stock_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'is_unique' => 'boolean',
            'is_featured' => 'boolean',
            'condition' => ProductCondition::class,
            'status' => ProductStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventoryReservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->published()->whereColumn('stock_quantity', '>', 'reserved_quantity');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function availableStock(): int
    {
        return max(0, (int) $this->stock_quantity - (int) $this->reserved_quantity);
    }

    public function isPurchasable(): bool
    {
        return $this->status === ProductStatus::Published && $this->availableStock() > 0;
    }

    public function isSoldOut(): bool
    {
        return $this->availableStock() <= 0;
    }

    public function formattedPrice(): string
    {
        return config('ukay.currency_symbol', '₱').number_format((float) $this->price, 2);
    }

    public function maxOrderableQuantity(): int
    {
        $available = $this->availableStock();

        if ($this->is_unique && config('ukay.inventory.enforce_unique_max_qty', true)) {
            return min(1, $available);
        }

        return $available;
    }
}
