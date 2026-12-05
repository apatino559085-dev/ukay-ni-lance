<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductCondition;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $size = '';

    #[Url(except: '')]
    public string $condition = '';

    #[Url(as: 'min_price', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max_price', except: '')]
    public string $maxPrice = '';

    #[Url(except: 'available')]
    public string $availability = 'available';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public function updating(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'category',
            'size',
            'condition',
            'minPrice',
            'maxPrice',
        ]);
        $this->availability = 'available';
        $this->sort = 'newest';
        $this->resetPage();
    }

    public function render(ProductService $productService): View
    {
        $products = $productService->filterCatalog([
            'search' => $this->search,
            'category' => $this->category,
            'size' => $this->size,
            'condition' => $this->condition,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'availability' => $this->availability,
            'sort' => $this->sort,
        ], 24);

        return view('livewire.storefront.product-catalog', [
            'products' => $products,
            'categories' => $productService->activeCategoriesWithCounts(),
            'sizes' => $productService->availableSizes(),
            'conditions' => ProductCondition::cases(),
        ]);
    }
}
