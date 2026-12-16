@extends('admin.layouts.app')

@section('title', 'Global Products — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <div>
            <h1 class="title">Global Products</h1>
            <p class="muted" style="margin: 4px 0 0;">Master starter products that can be auto-imported or pushed into any shop.</p>
        </div>
        <a class="button primary" href="{{ route('admin.global-catalog.products.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Product</span>
        </a>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('admin.global-catalog.products.index') }}">
            <label class="field">
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Product name or SKU...">
            </label>

            <label class="field">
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

            <label class="field field-sm">
                <span>Per Page</span>
                <select name="per_page" data-no-select2>
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', 25) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>

            <button class="button primary" type="submit">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                <span>Filter</span>
            </button>
            @if (! empty($selectedShopTypeId) || request()->filled('search'))
                <a class="button" href="{{ route('admin.global-catalog.products.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-panel">
            <table class="data-table" data-datatable="true" data-server-paged="true">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Shop Type</th>
                        <th>Category</th>
                        <th>Purchase</th>
                        <th>Sale</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $categoryName = $product->globalCategory?->name ?? $product->category?->name ?? '-';
                        @endphp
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
                            <td>{{ $categoryName }}</td>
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
                        <tr><td colspan="6" class="muted">No global products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($products, 'links'))
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
