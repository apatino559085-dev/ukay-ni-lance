<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('storefront.shop');
    }

    public function show(Product $product, ProductService $productService): View
    {
        if (! Gate::allows('view', $product)) {
            abort(404);
        }

        $product->load(['category', 'images']);

        return view('storefront.product-show', [
            'product' => $product,
            'relatedProducts' => $productService->relatedProducts($product, 4),
            'storeSettings' => $productService->storeSettings(),
        ]);
    }
}
