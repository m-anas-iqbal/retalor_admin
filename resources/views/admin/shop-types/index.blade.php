@extends('admin.layouts.app')

@section('title', 'Shop Types — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Shop Types</h1>
        <a class="button primary" href="{{ route('admin.shop-types.create') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Add Shop Type</span>
        </a>
    </div>

    <section class="panel">
        <div class="table-panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Shop Type</th>
                        <th>Catalog &amp; Usage</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shopTypes as $shopType)
                        <tr>
                            <td>
                                <strong>{{ $shopType->name }}</strong>
                                <div class="muted">{{ $shopType->slug }}</div>
                                @if ($shopType->description)
                                    <div class="muted">{{ \Illuminate\Support\Str::limit($shopType->description, 80) }}</div>
                                @endif
                            </td>
                            <td>
                                {{ (int) ($shopType->global_categories_count ?? 0) }} Categories ·
                                {{ (int) ($shopType->global_products_count ?? 0) }} Products ·
                                {{ (int) ($shopType->shops_count ?? 0) }} Shops
                            </td>
                            <td>
                                <span class="badge {{ $shopType->is_active ? 'badge-success' : 'badge-muted' }}">
                                    {{ $shopType->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button soft" href="{{ route('admin.global-catalog.index', ['shop_type_id' => $shopType->id]) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                                        <span>Catalog</span>
                                    </a>
                                    <a class="button" href="{{ route('admin.shop-types.edit', $shopType) }}">
                                        <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        <span>Edit</span>
                                    </a>
                                    <form method="post" action="{{ route('admin.shop-types.destroy', $shopType) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." data-confirm="Delete this shop type and its global catalog items?" data-confirm-title="Delete Shop Type" data-confirm-btn="Yes, Delete" data-confirm-danger="true">
                                            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No shop types found. Create one to start building starter catalogs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($shopTypes, 'links'))
            <div class="pagination-wrap">{{ $shopTypes->links() }}</div>
        @endif
    </section>
@endsection
