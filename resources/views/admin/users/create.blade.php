@extends('admin.layouts.app')

@section('title', 'Add Shopkeeper — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Add Shopkeeper</h1>
        <a class="button" href="{{ route('admin.api-users.index') }}">Back</a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.api-users.store') }}">
            @csrf
            @include('admin.users.partials.form', ['user' => null])
            <button class="button primary" type="submit" data-loading-text="Creating...">Create Shopkeeper</button>
        </form>
    </section>
@endsection
