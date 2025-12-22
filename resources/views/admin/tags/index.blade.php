@extends('layouts.app')

@section('title', 'Tags Management')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => 'Tags Management',
            'subtitle' => 'Create and manage content tags',
            'actionText' => 'Create Tag',
            'actionId' => 'create-tag-btn',
        ])
        @include('admin.tags.partials.tags-content', ['tags' => $tags])
    </div>
@endsection
