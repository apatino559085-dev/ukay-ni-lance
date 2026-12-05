<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Tops', 'description' => 'Vintage tees, blouses, polos, and everyday tops.'],
            ['name' => 'Bottoms', 'description' => 'Denim jeans, cargo pants, trousers, and skirts.'],
            ['name' => 'Dresses', 'description' => 'Casual sundresses, midi dresses, and preloved pieces.'],
            ['name' => 'Jackets & Hoodies', 'description' => 'Windbreakers, denim jackets, cardigans, and hoodies.'],
            ['name' => 'Shoes', 'description' => 'Curated sneakers, loafers, and boots.'],
            ['name' => 'Shirt', 'description' => 'T-shirts, polos, graphic tees, and button-up shirts.'],
            ['name' => 'Bags', 'description' => 'Tote bags, shoulder bags, and retro backpacks.'],
            ['name' => 'Accessories', 'description' => 'Belts, caps, scarves, and statement pieces.'],
            ['name' => 'Kids', 'description' => 'Washed and ready-to-wear kids secondhand apparel.'],
            ['name' => 'Others', 'description' => 'Other curated preloved items not listed above.'],
        ];

        foreach ($categories as $index => $item) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
