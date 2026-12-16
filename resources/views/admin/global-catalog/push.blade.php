@extends('admin.layouts.app')

@section('title', 'Push Catalog to Shop — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <div>
            <h1 class="title">Push Catalog to Shop</h1>
            <p class="muted" style="margin: 4px 0 0;">Send a starter catalog directly into any registered shop in one click.</p>
        </div>
        <a class="button" href="{{ route('admin.global-catalog.products.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>View Global Products</span>
        </a>
    </div>

    <section class="panel">
        <div class="status-banner" style="margin-bottom: 20px;">
            <span class="badge badge-success">Safe Sync</span>
            <div>
                <strong>Existing items are never overwritten.</strong>
                <div class="muted">Missing categories and products are copied into the selected shop starting at 0 stock; duplicates are automatically skipped.</div>
            </div>
        </div>

        <form class="form" method="post" action="{{ route('admin.global-catalog.push-to-shop') }}">
            @csrf

            <label class="field">
                <span>Target Shop</span>
                <select name="shop_id" class="@error('shop_id') is-invalid @enderror" @error('shop_id') aria-invalid="true" @enderror required>
                    <option value="">Select shop</option>
                    @foreach ($shops as $shop)
                        <option value="{{ $shop->id }}" @selected((string) old('shop_id') === (string) $shop->id)>
                            {{ $shop->name }}
                            @if ($shop->owner)
                                — {{ $shop->owner->name }}
                            @endif
                            @if ($shop->shopType)
                                ({{ $shop->shopType->name }})
                            @endif
                        </option>
                    @endforeach
                </select>
                @error('shop_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="field">
                <span>Source Shop Type Catalog</span>
                <select name="shop_type_id" class="@error('shop_type_id') is-invalid @enderror" @error('shop_type_id') aria-invalid="true" @enderror required>
                    <option value="">Select shop type</option>
                    @foreach ($shopTypes as $shopType)
                        <option value="{{ $shopType->id }}" @selected((string) old('shop_type_id') === (string) $shopType->id)>
                            {{ $shopType->name }}
                            ({{ (int) ($shopType->global_categories_count ?? 0) }} Categories · {{ (int) ($shopType->global_products_count ?? 0) }} Products)
                        </option>
                    @endforeach
                </select>
                @error('shop_type_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Pushing..." data-confirm="Push missing catalog items to this shop?" data-confirm-title="Push Catalog" data-confirm-btn="Yes, Push">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    <span>Push Catalog to Shop</span>
                </button>
            </div>
        </form>
    </section>
@endsection
