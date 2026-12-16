@extends('admin.layouts.app')

@section('title', 'Edit Shopkeeper — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Edit Shopkeeper</h1>
        <a class="button" href="{{ route('admin.api-users.index') }}">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Back</span>
        </a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.api-users.update', $user) }}">
            @csrf
            @method('put')
            @include('admin.users.partials.form', ['user' => $user])
            <button class="button primary" type="submit" data-loading-text="Saving...">Save Changes</button>
        </form>
    </section>
@endsection
