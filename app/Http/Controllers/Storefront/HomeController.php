<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ProductService $productService): View
    {
        return view('storefront.home', [
            'featuredProducts' => $productService->featuredProducts(8),
            'latestArrivals' => $productService->latestArrivals(8),
            'saleProducts' => $productService->saleProducts(4),
            'categories' => $productService->activeCategoriesWithCounts(),
            'storeSettings' => $productService->storeSettings(),
        ]);
    }
}
