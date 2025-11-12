@extends('layouts.app')

@section('content')
<div class="p-8">
    <h1 class="text-2xl font-bold mb-4">Contacts</h1>

    <div class="space-y-4">
        <div class="border p-4 rounded-xl shadow-sm">
            <h2 class="text-lg font-semibold">Alice Smith</h2>
            <p class="text-gray-600">alice@example.com</p>
            <p class="text-gray-400 text-sm">Lead Developer</p>
        </div>

        <div class="border p-4 rounded-xl shadow-sm">
            <h2 class="text-lg font-semibold">Bob Johnson</h2>
            <p class="text-gray-600">bob@example.com</p>
            <p class="text-gray-400 text-sm">Project Manager</p>
        </div>

        <div class="border p-4 rounded-xl shadow-sm">
            <h2 class="text-lg font-semibold">Carol Lee</h2>
            <p class="text-gray-600">carol@example.com</p>
            <p class="text-gray-400 text-sm">Designer</p>
        </div>
    </div>
</div>
@endsection
