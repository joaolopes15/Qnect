@extends('layouts.app')

@section('title', 'Users Management')

@section('content')
    <div class="max-w-6xl px-3 py-2 mx-auto">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Users Management</h1>
        @include('admin.partials.users-content', ['users' => $users])
    </div>
@endsection
