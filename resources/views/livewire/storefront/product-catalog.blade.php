<div x-data="{ filtersOpen: false }" class="space-y-6">
    {{-- Top Search, Sort & Mobile Filter Toggle --}}
    <div class="flex flex-col md:flex-row gap-3 md:items-center justify-between bg-white p-4 rounded-2xl border border-stone-200">
        <div class="flex-1 flex gap-2">
            <label for="catalog-search" class="sr-only">Search catalog</label>
            <input
                id="catalog-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by item name, brand, or SKU (e.g. UKY-0001)..."
                class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
            >
            <button
                type="button"
                @click="filtersOpen = !filtersOpen"
                class="md:hidden shrink-0 rounded-xl border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-100"
            >
                Filters
            </button>
        </div>

        <div class="flex items-center gap-3">
            <label for="catalog-sort" class="text-xs font-semibold uppercase tracking-wide text-stone-500">Sort</label>
            <select
                id="catalog-sort"
                wire:model.live="sort"
                class="rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
            >
                <option value="newest">Newest Drops</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Filter Sidebar --}}
        <aside
            :class="filtersOpen ? 'block' : 'hidden md:block'"
            class="lg:col-span-3 bg-white rounded-2xl border border-stone-200 p-5 space-y-5"
        >
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-stone-900">Filters</h2>
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="text-xs font-semibold text-emerald-700 hover:underline"
                >
                    Reset all
                </button>
            </div>

            {{-- Category --}}
            <div>
                <label for="filter-category" class="block text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">Category</label>
                <select id="filter-category" wire:model.live="category" class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}">{{ $cat->name }} ({{ $cat->available_products_count }})</option>
                    @endforeach
                </select>
            </div>

            {{-- Availability --}}
            <div>
                <label for="filter-availability" class="block text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">Availability</label>
                <select id="filter-availability" wire:model.live="availability" class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="available">Available Only</option>
                    <option value="all">Include Sold Out</option>
                    <option value="sold">Sold Out Only</option>
                </select>
            </div>

            {{-- Size --}}
            <div>
                <label for="filter-size" class="block text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">Size</label>
                <select id="filter-size" wire:model.live="size" class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">All Sizes</option>
                    @foreach ($sizes as $sizeOption)
                        <option value="{{ $sizeOption }}">{{ $sizeOption }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Condition --}}
            <div>
                <label for="filter-condition" class="block text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">Condition</label>
                <select id="filter-condition" wire:model.live="condition" class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">Any Condition</option>
                    @foreach ($conditions as $cond)
                        <option value="{{ $cond->value }}">{{ $cond->label() }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Price Range --}}
            <div>
                <span class="block text-xs font-semibold uppercase tracking-wide text-stone-500 mb-1.5">Price Range (₱)</span>
                <div class="grid grid-cols-2 gap-2">
                    <input
                        type="number"
                        min="0"
                        wire:model.live.debounce.400ms="minPrice"
                        placeholder="Min ₱"
                        class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    >
                    <input
                        type="number"
                        min="0"
                        wire:model.live.debounce.400ms="maxPrice"
                        placeholder="Max ₱"
                        class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    >
                </div>
            </div>
        </aside>

        {{-- Product Grid --}}
        <div class="lg:col-span-9 space-y-6">
            <div class="flex items-center justify-between text-sm text-stone-500">
                <span>Showing <strong class="text-stone-900">{{ $products->total() }}</strong> piece(s)</span>
                <span wire:loading class="text-emerald-700 font-medium">Updating results...</span>
            </div>

            <div wire:loading.class="opacity-60 transition" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
                @forelse ($products as $product)
                    <x-product-card :product="$product" :key="$product->id" />
                @empty
                    <div class="col-span-full rounded-2xl bg-white border border-stone-200 p-12 text-center space-y-3">
                        <p class="text-base font-semibold text-stone-800">No items matched your current filters.</p>
                        <p class="text-sm text-stone-500">Try clearing a filter or toggling availability to see more pieces.</p>
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="inline-flex items-center rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            Clear Filters
                        </button>
                    </div>
                @endforelse
            </div>

            <div>
                {{ $products->links() }}
            </div>
        </div>
    </div>
</div>
