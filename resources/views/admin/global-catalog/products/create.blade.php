@extends('admin.layouts.app')

@section('title', 'Add Global Product — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Add Global Product</h1>
        <a class="button" href="{{ route('admin.global-catalog.products.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back</span>
        </a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.global-catalog.products.store') }}">
            @csrf

            <div class="grid two">
                <label class="field">
                    <span>Shop Type</span>
                    <select name="shop_type_id" data-catalog-shop-type class="@error('shop_type_id') is-invalid @enderror" @error('shop_type_id') aria-invalid="true" @enderror required>
                        <option value="">Select shop type</option>
                        @foreach ($shopTypes as $shopType)
                            <option value="{{ $shopType->id }}" @selected((string) old('shop_type_id', request('shop_type_id')) === (string) $shopType->id)>
                                {{ $shopType->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('shop_type_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Category (Optional)</span>
                    <select name="global_category_id" data-catalog-category class="@error('global_category_id') is-invalid @enderror" @error('global_category_id') aria-invalid="true" @enderror>
                        <option value="">No category</option>
                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                data-shop-type="{{ $category->shop_type_id }}"
                                @selected((string) old('global_category_id') === (string) $category->id)
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('global_category_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <label class="field">
                <span>Product Name</span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="e.g. Tapal Danedar 900g"
                    class="@error('name') is-invalid @enderror"
                    @error('name') aria-invalid="true" @enderror
                    required
                >
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="grid two">
                <label class="field">
                    <span>SKU / Code (Optional)</span>
                    <input
                        type="text"
                        name="sku"
                        value="{{ old('sku') }}"
                        placeholder="e.g. KIR-TEA-900"
                        class="@error('sku') is-invalid @enderror"
                        @error('sku') aria-invalid="true" @enderror
                    >
                    @error('sku')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Unit (Optional)</span>
                    <input
                        type="text"
                        name="unit"
                        value="{{ old('unit') }}"
                        placeholder="e.g. pack, pcs, box, kg"
                        class="@error('unit') is-invalid @enderror"
                        @error('unit') aria-invalid="true" @enderror
                    >
                    @error('unit')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="grid two">
                <label class="field">
                    <span>Default Purchase Price (PKR)</span>
                    <input
                        type="number"
                        name="default_purchase_price"
                        min="0"
                        step="0.01"
                        value="{{ old('default_purchase_price', 0) }}"
                        class="@error('default_purchase_price') is-invalid @enderror"
                        @error('default_purchase_price') aria-invalid="true" @enderror
                        required
                    >
                    @error('default_purchase_price')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Default Sale Price (PKR)</span>
                    <input
                        type="number"
                        name="default_sale_price"
                        min="0"
                        step="0.01"
                        value="{{ old('default_sale_price', 0) }}"
                        class="@error('default_sale_price') is-invalid @enderror"
                        @error('default_sale_price') aria-invalid="true" @enderror
                        required
                    >
                    @error('default_sale_price')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Saving...">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Save Product</span>
                </button>
            </div>
        </form>
    </section>
@endsection
