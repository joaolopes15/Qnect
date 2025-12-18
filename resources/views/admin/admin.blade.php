@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="max-w-6xl px-3 py-2 mx-auto">
        @php
            $usersContent = view('admin.partials.users-content', ['users' => $users])->render();
            $tagsContent = view('admin.partials.tags-content', ['tags' => $tags])->render();

            $tabs = [
                [
                    'id' => 'users',
                    'label' => 'Users',
                    'content' => $usersContent,
                ],
                [
                    'id' => 'tags',
                    'label' => 'Tags',
                    'content' => $tagsContent,
                ],
            ];
        @endphp
        @include('partials.tab-list', ['tabs' => $tabs])
    </div>
@endsection
