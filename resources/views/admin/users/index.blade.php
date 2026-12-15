@extends('admin.layouts.app')

@section('title', 'Shopkeepers — '.config('brand.name'))

@section('content')
    <div class="topbar">
        <h1 class="title">Shopkeepers</h1>
        <a class="button primary" href="{{ route('admin.api-users.create') }}">Add Shopkeeper</a>
    </div>

    <section class="panel">
        <div class="table-panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge badge-success">Shopkeeper</span></td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="{{ route('admin.api-users.edit', $user) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.api-users.destroy', $user) }}">
                                        @csrf
                                        @method('delete')
                                        <button class="button danger" type="submit" data-loading-text="Deleting..." onclick="return confirm('Delete this shopkeeper?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No shopkeepers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $users->links() }}</div>
    </section>
@endsection
