@extends('layouts.app')

@section('title', 'Users Management')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => 'Users Management',
            'subtitle' => 'Manage user accounts and permissions',
            'actionText' => 'Create User',
            'actionId' => 'create-user-btn',
        ])
        @include('admin.users.partials.users-content', ['users' => $users])
    </div>
@endsection
