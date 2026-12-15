@extends('admin.layouts.app')

@section('title', 'Edit Subscription — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Edit Subscription</h1>
        <a class="button" href="{{ route('admin.subscriptions.index') }}">Back</a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.subscriptions.update', $subscription) }}">
            @csrf
            @method('put')
            @include('admin.subscriptions.partials.form', ['subscription' => $subscription])

            <div class="actions mt-4">
                <button class="button primary" type="submit" data-loading-text="Updating...">Update Subscription</button>
            </div>
        </form>
    </section>
@endsection
