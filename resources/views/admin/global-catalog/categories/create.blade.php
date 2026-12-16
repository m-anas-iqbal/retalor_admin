@extends('admin.layouts.app')

@section('title', 'Add Global Category — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Add Global Category</h1>
        <a class="button" href="{{ route('admin.global-catalog.categories.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back</span>
        </a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.global-catalog.categories.store') }}">
            @csrf

            <label class="field">
                <span>Shop Type</span>
                <select name="shop_type_id" class="@error('shop_type_id') is-invalid @enderror" @error('shop_type_id') aria-invalid="true" @enderror required>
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
                <span>Category Name</span>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="e.g. Beverages, Medicines, Chargers"
                    class="@error('name') is-invalid @enderror"
                    @error('name') aria-invalid="true" @enderror
                    required
                >
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Saving...">
                    <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Save Category</span>
                </button>
            </div>
        </form>
    </section>
@endsection
