@extends('admin.layouts.app')

@section('title', 'Edit Plan — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Edit Plan</h1>
        <a class="button" href="{{ route('admin.plans.index') }}">Back</a>
    </div>

    <section class="panel">
        <form class="form" method="post" action="{{ route('admin.plans.update', $plan) }}">
            @csrf
            @method('put')
            @include('admin.plans.partials.form', ['plan' => $plan])

            <div class="actions mt-4">
                <button class="button primary" type="submit" data-loading-text="Updating...">Update Plan</button>
            </div>
        </form>
    </section>
@endsection
