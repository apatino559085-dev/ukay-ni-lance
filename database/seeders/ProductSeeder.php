<?php

namespace Database\Seeders;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->orderBy('sort_order')->get();
        if ($categories->isEmpty()) {
            return;
        }

        $palette = ['#1f2937', '#3f6212', '#7c2d12', '#1e3a8a', '#581c87', '#831843', '#0f766e', '#92400e'];
        $sampleTitles = [
            'Tops' => ['Vintage Boxy Pocket Tee', 'Striped Knit Polo Shirt', 'Oversized Linen Button-Down', 'Y2K Ribbed Baby Tee', 'Retro Ringer T-Shirt'],
            'Bottoms' => ['90s Straight-Leg Denim', 'Relaxed Pleated Trousers', 'Cargo Utility Pants', 'High-Waist Corduroy Skirt', 'Classic Chino Shorts'],
            'Dresses' => ['Floral Cotton Sundress', 'Denim Pinafore Dress', 'Minimalist Linen Midi Dress', 'Retro Wrap Dress', 'Ribbed Knit Slip Dress'],
            'Jackets & Hoodies' => ['Heavyweight Pullover Hoodie', '80s Colorblock Windbreaker', 'Washed Trucker Denim Jacket', 'Wool Blend Overshirt', 'Cropped Zip Fleece'],
            'Shoes' => ['Retro Canvas Low-Tops', 'Leather Penny Loafers', 'Chunky Trail Runners', 'Suede Ankle Boots', 'Classic Slip-On Sneakers'],
            'Bags' => ['Canvas Utility Tote Bag', 'Y2K Nylon Shoulder Bag', 'Vintage Leather Crossbody', 'Corduroy Mini Backpack', 'Quilted Weekender Duffel'],
            'Accessories' => ['Washed Dad Cap', 'Braided Leather Belt', 'Silk Printed Neckerchief', 'Ribbed Knit Beanie', 'Retro Metal Buckle Belt'],
            'Kids' => ['Kids Striped Cotton Tee', 'Kids Denim Overalls', 'Kids Fleece Zip Hoodie', 'Kids Checked Playsuit', 'Kids Corduroy Jacket'],
        ];

        $counter = 1;
        foreach ($categories as $catIndex => $category) {
            $titles = $sampleTitles[$category->name] ?? ['Curated Thrift Piece 1', 'Curated Thrift Piece 2', 'Curated Thrift Piece 3', 'Curated Thrift Piece 4', 'Curated Thrift Piece 5'];

            foreach ($titles as $idx => $title) {
                $sku = sprintf('UKY-%04d', $counter);
                $slug = Str::slug($title).'-'.strtolower($sku);
                $price = [180, 250, 320, 450, 580, 750, 890][$counter % 7];
                $isSold = $counter % 10 === 0; // 4 sold-out items out of 40 for storefront testing
                $isFeatured = $idx === 0 || ($counter % 5 === 0);

                $product = Product::query()->updateOrCreate(
                    ['sku' => $sku],
                    [
                        'category_id' => $category->id,
                        'name' => $title,
                        'slug' => $slug,
                        'description' => "Authentic one-of-one secondhand {$category->name} find. Carefully washed, steamed, and inspected for quality.",
                        'price' => $price,
                        'compare_at_price' => $counter % 3 === 0 ? $price + 150 : null,
                        'cost_price' => round($price * 0.35, 2),
                        'brand' => ['Uniqlo', 'Levi\'s', 'Gap', 'Nike', 'Zara', 'Carhartt', 'Muji', 'Vintage Tag'][$counter % 8],
                        'size' => ['XS', 'S', 'M', 'L', 'XL', 'Free Size'][$counter % 6],
                        'condition' => [ProductCondition::Excellent, ProductCondition::Good, ProductCondition::Fair][$counter % 3],
                        'flaws_notes' => ($counter % 3 === 2) ? 'Minor vintage fade consistent with age; no holes.' : null,
                        'measurements' => [
                            'chest_in' => 36 + ($counter % 8),
                            'length_in' => 23 + ($counter % 7),
                            'unit' => 'inches',
                        ],
                        'stock_quantity' => $isSold ? 0 : 1,
                        'reserved_quantity' => 0,
                        'is_unique' => true,
                        'is_featured' => $isFeatured,
                        'status' => ProductStatus::Published,
                    ]
                );

                $imagePath = "products/sample-{$sku}.svg";
                if (! Storage::disk('public')->exists($imagePath)) {
                    $bg = $palette[$catIndex % count($palette)];
                    $safeTitle = htmlspecialchars($title, ENT_XML1);
                    $safeCat = htmlspecialchars($category->name, ENT_XML1);
                    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <rect width="600" height="600" fill="{$bg}"/>
  <rect x="30" y="30" width="540" height="540" rx="20" fill="none" stroke="#ffffff" stroke-opacity="0.25" stroke-width="2"/>
  <text x="300" y="255" font-family="Arial, sans-serif" font-size="22" fill="#e5e7eb" text-anchor="middle">{$safeCat}</text>
  <text x="300" y="305" font-family="Arial, sans-serif" font-size="26" font-weight="bold" fill="#ffffff" text-anchor="middle">{$safeTitle}</text>
  <text x="300" y="355" font-family="Arial, sans-serif" font-size="18" fill="#d1d5db" text-anchor="middle">{$sku} · ₱{$price}</text>
</svg>
SVG;
                    Storage::disk('public')->put($imagePath, $svg);
                }

                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'sort_order' => 0],
                    [
                        'image_path' => $imagePath,
                        'alt_text' => $title,
                    ]
                );

                $counter++;
            }
        }
    }
}
