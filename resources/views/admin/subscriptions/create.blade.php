@extends('admin.layouts.app')

@section('title', 'Create Subscription — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Create Subscription</h1>
        <a class="button" href="{{ route('admin.subscriptions.index') }}">Back</a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.subscriptions.store') }}">
            @csrf
            @include('admin.subscriptions.partials.form')

            <div class="actions mt-4">
                <button class="button primary" type="submit" data-loading-text="Saving...">Save Subscription</button>
            </div>
        </form>
    </section>
@endsection
