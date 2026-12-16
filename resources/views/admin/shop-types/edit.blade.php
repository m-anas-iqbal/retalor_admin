@extends('admin.layouts.app')

@section('title', 'Edit Shop Type — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Edit Shop Type</h1>
        <a class="button" href="{{ route('admin.shop-types.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back</span>
        </a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.shop-types.update', $shopType) }}">
            @csrf
            @method('put')

            <label class="field">
                <span>Name</span>
                <input name="name" type="text" value="{{ old('name', $shopType->name) }}" class="@error('name') is-invalid @enderror" @error('name') aria-invalid="true" @enderror required>
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="field">
                <span>Slug (Optional)</span>
                <input name="slug" type="text" value="{{ old('slug', $shopType->slug) }}" placeholder="auto-generated if empty" class="@error('slug') is-invalid @enderror" @error('slug') aria-invalid="true" @enderror>
                @error('slug')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="field">
                <span>Description</span>
                <textarea name="description" rows="3" class="@error('description') is-invalid @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $shopType->description) }}</textarea>
                @error('description')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="checkbox">
                <input type="hidden" name="is_active" value="0">
                <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $shopType->is_active))>
                <span>Active shop type</span>
            </label>

            <div class="actions mt-4" style="justify-content: flex-start;">
                <button class="button primary" type="submit" data-loading-text="Updating...">Update Shop Type</button>
            </div>
        </form>
    </section>
@endsection
