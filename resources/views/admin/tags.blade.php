@extends('layouts.app')

@section('title', 'Tags Management')

@section('content')
    <div class="max-w-6xl px-3 py-2 mx-auto">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Tags Management</h1>
        @include('admin.partials.tags-content', ['tags' => $tags])
    </div>
@endsection
