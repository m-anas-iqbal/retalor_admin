@extends('admin.layouts.app')

@section('title', 'Edit Shopkeeper — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Edit Shopkeeper</h1>
        <a class="button" href="{{ route('admin.api-users.index') }}">Back</a>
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
