<?php

namespace Database\Factories;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement([
            'Vintage Oversized Graphic Tee',
            'Y2K Cropped Cardigan',
            'High-Waist Mom Jeans',
            'Corduroy Button-Down Shirt',
            'Retro Windbreaker Jacket',
            'Pleated Midi Skirt',
            'Linen Relaxed Trousers',
            'Classic Denim Jacket',
            'Boxy Workwear Overshirt',
            'Knitted Vest Top',
        ]).' '.fake()->colorName();

        $price = fake()->randomElement([150, 199, 249, 299, 349, 399, 499, 599, 750, 899]);
        $hasCompare = fake()->boolean(35);

        return [
            'category_id' => Category::factory(),
            'sku' => 'UKY-'.strtoupper(Str::random(6)),
            'name' => $name,
            'slug' => Str::slug($name).'-'.strtolower(Str::random(5)),
            'description' => 'Curated secondhand ukay-ukay piece. Washed, steamed, and ready to wear. Only one piece available unless noted.',
            'price' => $price,
            'compare_at_price' => $hasCompare ? $price + 150 : null,
            'cost_price' => round($price * 0.35, 2),
            'brand' => fake()->randomElement(['Uniqlo', 'Zara', 'Levi\'s', 'Gap', 'H&M', 'Carhartt', 'Nike', 'Thrifted Vintage']),
            'size' => fake()->randomElement(['XS', 'S', 'M', 'L', 'XL', 'Free Size']),
            'condition' => fake()->randomElement(ProductCondition::cases()),
            'flaws_notes' => null,
            'measurements' => [
                'chest_in' => fake()->numberBetween(34, 46),
                'length_in' => fake()->numberBetween(22, 30),
                'unit' => 'inches',
            ],
            'stock_quantity' => 1,
            'reserved_quantity' => 0,
            'is_unique' => true,
            'is_featured' => fake()->boolean(25),
            'status' => ProductStatus::Published,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_quantity' => 0,
            'reserved_quantity' => 0,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProductStatus::Draft,
        ]);
    }
}
