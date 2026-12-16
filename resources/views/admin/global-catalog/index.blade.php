@extends('admin.layouts.app')

@section('title', 'Global Catalog — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <div>
            <h1 class="title">Global Master Catalog</h1>
            <p class="muted" style="margin: 4px 0 0;">Manage starter categories &amp; products by shop type, and push catalogs to any shop.</p>
        </div>
        <a class="button" href="{{ route('admin.shop-types.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
            <span>Manage Shop Types</span>
        </a>
    </div>

    {{-- Filter by Shop Type --}}
    <section class="panel" style="margin-bottom: 18px;">
        <form method="get" action="{{ route('admin.global-catalog.index') }}" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;">
            <label class="field" style="flex: 1 1 260px; margin-bottom: 0;">
                <span>Filter by Shop Type</span>
                <select name="shop_type_id">
                    <option value="">All Shop Types</option>
                    @foreach ($shopTypes as $shopType)
                        <option value="{{ $shopType->id }}" @selected((string) ($selectedShopTypeId ?? '') === (string) $shopType->id)>
                            {{ $shopType->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button class="button primary" type="submit">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                <span>Filter</span>
            </button>
            @if (! empty($selectedShopTypeId))
                <a class="button" href="{{ route('admin.global-catalog.index') }}">Show All</a>
            @endif
        </form>
    </section>

    {{-- Push Catalog to a Shop --}}
    <section class="panel" style="margin-bottom: 18px;">
        <div class="panel-header compact">
            <div>
                <p class="eyebrow">1-Click Sync</p>
                <h2 class="title title-sm">Push Catalog to a Shop</h2>
            </div>
        </div>
        <p class="muted" style="margin: 0 0 14px;">Copies missing categories &amp; products from the selected Shop Type into the target shop with 0 stock. Existing shop items are safely skipped.</p>

        <form method="post" action="{{ route('admin.global-catalog.push-to-shop') }}">
            @csrf
            <div class="grid two">
                <label class="field">
                    <span>Target Shop</span>
                    <select name="shop_id" class="@error('shop_id') is-invalid @enderror" required>
                        <option value="">Select shop</option>
                        @foreach ($shops as $shop)
                            <option value="{{ $shop->id }}" @selected((string) old('shop_id') === (string) $shop->id)>
                                {{ $shop->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('shop_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Source Shop Type Catalog</span>
                    <select name="shop_type_id" class="@error('shop_type_id') is-invalid @enderror" required>
                        <option value="">Select shop type</option>
                        @foreach ($shopTypes as $shopType)
                            <option value="{{ $shopType->id }}" @selected((string) old('shop_type_id', $selectedShopTypeId ?? '') === (string) $shopType->id)>
                                {{ $shopType->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('shop_type_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Pushing..." data-confirm="Push missing catalog items to this shop?" data-confirm-title="Push Catalog" data-confirm-btn="Yes, Push">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    <span>Push Catalog to Shop</span>
                </button>
            </div>
        </form>
    </section>

    {{-- Categories & Add Product Forms --}}
    <div class="grid two" style="margin-bottom: 18px; align-items: start;">
        {{-- Global Categories --}}
        <section class="panel">
            <div class="panel-header compact">
                <div>
                    <p class="eyebrow">Categories</p>
                    <h2 class="title title-sm">Global Categories ({{ $categories->count() }})</h2>
                </div>
            </div>

            <form class="form" method="post" action="{{ route('admin.global-catalog.categories.store') }}" style="margin-bottom: 18px;">
                @csrf
                <label class="field">
                    <span>Shop Type</span>
                    <select name="shop_type_id" required>
                        <option value="">Select shop type</option>
                        @foreach ($shopTypes as $shopType)
                            <option value="{{ $shopType->id }}" @selected((string) old('shop_type_id', $selectedShopTypeId ?? '') === (string) $shopType->id)>
                                {{ $shopType->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="field">
                    <span>Category Name</span>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Beverages, Medicines, Chargers" required>
                </label>

                <div>
                    <button class="button primary" type="submit" data-loading-text="Adding...">
                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Add Global Category</span>
                    </button>
                </div>
            </form>

            <div class="table-panel">
                <table class="data-table" style="min-width: 0;">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Shop Type</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td><strong>{{ $category->name }}</strong></td>
                                <td><span class="badge badge-muted">{{ $category->shopType?->name ?? '-' }}</span></td>
                                <td>
                                    <div class="actions">
                                        <form method="post" action="{{ route('admin.global-catalog.categories.destroy', $category) }}">
                                            @csrf
                                            @method('delete')
                                            <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this global category?" data-confirm-title="Delete Category" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path></svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">No global categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Add Global Product --}}
        <section class="panel">
            <div class="panel-header compact">
                <div>
                    <p class="eyebrow">Master Product</p>
                    <h2 class="title title-sm">Add Global Product</h2>
                </div>
            </div>

            <form class="form" method="post" action="{{ route('admin.global-catalog.products.store') }}">
                @csrf

                <div class="grid two">
                    <label class="field">
                        <span>Shop Type</span>
                        <select name="shop_type_id" required>
                            <option value="">Select shop type</option>
                            @foreach ($shopTypes as $shopType)
                                <option value="{{ $shopType->id }}" @selected((string) old('shop_type_id', $selectedShopTypeId ?? '') === (string) $shopType->id)>
                                    {{ $shopType->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="field">
                        <span>Category (Optional)</span>
                        <select name="global_category_id">
                            <option value="">No category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('global_category_id') === (string) $category->id)>
                                    {{ $category->name }} ({{ $category->shopType?->name ?? 'Type' }})
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <label class="field">
                    <span>Product Name</span>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Tapal Danedar 900g" required>
                </label>

                <div class="grid two">
                    <label class="field">
                        <span>SKU / Code (Optional)</span>
                        <input type="text" name="sku" value="{{ old('sku') }}" placeholder="e.g. KIR-TEA-900">
                    </label>

                    <label class="field">
                        <span>Unit (Optional)</span>
                        <input type="text" name="unit" value="{{ old('unit') }}" placeholder="e.g. pack, pcs, box, kg">
                    </label>
                </div>

                <div class="grid two">
                    <label class="field">
                        <span>Default Purchase Price (PKR)</span>
                        <input type="number" name="default_purchase_price" min="0" step="0.01" value="{{ old('default_purchase_price', 0) }}" required>
                    </label>

                    <label class="field">
                        <span>Default Sale Price (PKR)</span>
                        <input type="number" name="default_sale_price" min="0" step="0.01" value="{{ old('default_sale_price', 0) }}" required>
                    </label>
                </div>

                <div>
                    <button class="button primary" type="submit" data-loading-text="Adding...">
                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Add Global Product</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Global Products Table --}}
    <section class="panel">
        <div class="panel-header compact">
            <div>
                <p class="eyebrow">Catalog Items</p>
                <h2 class="title title-sm">Global Products</h2>
            </div>
        </div>

        <div class="table-panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Shop Type</th>
                        <th>Category</th>
                        <th>Purchase Price</th>
                        <th>Sale Price</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <strong>{{ $product->name }}</strong>
                                <div class="muted">
                                    {{ $product->sku ?: 'No SKU' }}
                                    @if ($product->unit)
                                        · {{ $product->unit }}
                                    @endif
                                </div>
                            </td>
                            <td><span class="badge badge-muted">{{ $product->shopType?->name ?? '-' }}</span></td>
                            <td>{{ $product->category?->name ?? '-' }}</td>
                            <td>PKR {{ number_format((float) $product->default_purchase_price, 2) }}</td>
                            <td>PKR {{ number_format((float) $product->default_sale_price, 2) }}</td>
                            <td>
                                <div class="actions">
                                    <form method="post" action="{{ route('admin.global-catalog.products.destroy', $product) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this global product?" data-confirm-title="Delete Product" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No global products found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($products, 'links'))
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
