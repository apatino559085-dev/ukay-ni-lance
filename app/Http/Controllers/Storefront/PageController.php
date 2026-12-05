<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ShippingZone;
use App\Services\ProductService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function policies(ProductService $productService): View
    {
        return view('storefront.policies', [
            'storeSettings' => $productService->storeSettings(),
            'shippingZones' => ShippingZone::query()->active()->orderBy('base_rate')->get(),
        ]);
    }
}
