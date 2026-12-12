@extends('layouts.app')

@section('title', 'User accounts')
@section('breadcrumb', 'User accounts')
@section('eyebrow', 'Administration')
@section('heading', 'User accounts')
@section('description', 'Create and manage administrator and employee access.')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Add account</a>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="surface-panel" aria-labelledby="accounts-heading">
        <div class="surface-panel-header">
            <h2 id="accounts-heading">All accounts</h2>
            <span class="text-secondary small">{{ $users->total() }} total</span>
        </div>

        <div class="table-responsive">
            <table class="table account-table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Added</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="account-person-cell">
                                    <x-user-avatar :user="$user" size="tiny" />
                                    <span class="account-person-copy">
                                        <span class="table-primary-text">{{ $user->name }}</span>
                                        <span class="table-secondary-text">{{ $user->email }}</span>
                                        @if ($user->department)
                                            <span class="table-secondary-text">{{ $user->department->name }}</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge-role">{{ $user->role }}</span></td>
                            <td><span class="status-badge {{ $user->is_active ? 'status-active' : 'status-inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $user->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="link-action" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                                    @if ($user->is(auth()->user()))
                                        <span class="text-secondary small current-account">
                                            <span class="d-none d-md-inline">Current account</span>
                                            <span class="d-md-none">You</span>
                                        </span>
                                    @else
                                        <form method="POST"
                                              action="{{ route('admin.users.destroy', $user) }}"
                                              onsubmit="return confirm('Delete this account? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="link-action link-action-danger" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="surface-panel-body text-center">
                                    <h3 class="h6">No accounts yet</h3>
                                    <p class="text-secondary mb-3">Create an account to give a colleague access to TeamBoard.</p>
                                    <a class="btn btn-primary btn-sm" href="{{ route('admin.users.create') }}">Add account</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-3 border-top">{{ $users->links() }}</div>
        @endif
    </section>
@endsection
