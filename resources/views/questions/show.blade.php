@extends('layouts.app')

@section('content')
{{-- Question --}}
<div id="question-{{ $question->id }}" class="question-card bg-white border rounded shadow p-6 mb-6 relative">
    <h1 id="display-title-{{ $question->id }}" class="text-3xl font-bold mb-3">{{ $question->title }}</h1>
    <p id="display-body-{{ $question->id }}" class="mb-4 text-gray-700">{!! nl2br(e($question->content->content_body)) !!}</p>
    <p class="text-sm text-gray-500 mb-4">
        Author: {{ $question->content->author->username ?? 'Unknown' }} | 
        Votes: {{ $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
    </p>
    <div class="tags flex flex-wrap gap-2">
        @foreach($question->tags as $tag)
            <span class="bg-blue-200 text-blue-800 px-2 py-1 rounded text-sm">{{ $tag->name }}</span>
        @endforeach
    </div>

    @auth
    @can('update', $question)
        <div class="absolute bottom-4 right-4 flex gap-2">
            <button id="edit-btn-{{ $question->id }}" class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">
                Edit
            </button>
    @endcan

    @can('delete', $question)
        <form action="{{ route('questions.destroy', $question->id) }}" 
            method="POST"
            onsubmit="return confirm('Are you sure you want to delete this question? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">
                Delete
            </button>
        </form>
    </div>
    @endcan
    @endauth
</div>

{{-- Edit Question --}}
<div id="edit-form-{{ $question->id }}" class="hidden border p-4 rounded bg-gray-50 mb-6">
    <form action="{{ route('questions.update', $question->id) }}" method="POST" class="space-y-2">
        @csrf
        @method('PATCH')

        <input 
            type="text"
            name="title"
            value="{{ old('title', $question->title) }}"
            class="w-full border rounded p-2"
        >

        <textarea
            name="content_body"
            rows="4"
            class="w-full border rounded p-2"
        >{{ old('content_body', $question->content->content_body) }}</textarea>

        <div class="flex gap-2">
            <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">
                Save
            </button>
            <button type="button" class="cancel-btn bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">
                Cancel
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const editBtn = document.getElementById('edit-btn-{{ $question->id }}');
    const editForm = document.getElementById('edit-form-{{ $question->id }}');
    const questionCard = document.getElementById('question-{{ $question->id }}');
    const cancelBtn = editForm.querySelector('.cancel-btn');

    if(editBtn) {
        editBtn.addEventListener('click', () => {
            questionCard.classList.add('hidden');
            editForm.classList.remove('hidden');
        });

        cancelBtn.addEventListener('click', () => {
            editForm.classList.add('hidden');
            questionCard.classList.remove('hidden');
        });
    }
});
</script>

{{-- Create Answer --}}
@auth
@if(!$question->content->is_deleted)
<div class="mt-8">
    <h3 class="text-xl font-semibold mb-3">Your Answer</h3>

    <form id="answer-form" action="{{ route('answers.store', $question->id) }}" method="POST" class="space-y-4">
        @csrf

        <textarea 
            name="content_body" 
            rows="5"
            class="w-full border rounded p-3 focus:outline-none focus:ring"
            placeholder="Write your answer here..."
        ></textarea>

        <button 
            type="submit" 
            class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
            Submit Answer
        </button>
    </form>
</div>
@endif
@endauth

@guest
    <p class="mt-6 text-gray-600">
        <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post an answer.
    </p>
@endguest

{{-- Answers --}}
<h2 class="text-2xl font-semibold mb-4">Answers</h2>
<div id="answers-container" class="space-y-4">
    @forelse($question->answers->sortByDesc(fn($a) => $a->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1)) as $answer)
        <div id="answer-{{ $answer->id }}">
        <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition relative">
        <p id="display-answer-{{ $answer->id }}" class="text-gray-700 mb-2">{!! nl2br(e($answer->content->content_body)) !!}</p>
        <p class="text-xs text-gray-500">
            Author: {{ $answer->content->author->username ?? 'Unknown' }} | 
            Votes: {{ $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
        </p>

        @auth
        @can('update', $answer)
        <div class="absolute bottom-2 right-2 flex gap-2">
            <button id="edit-answer-btn-{{ $answer->id }}" class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">
                Edit
            </button>
        @endcan

        @can('delete', $answer)
            <form action="{{ route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) }}" method="POST" 
                onsubmit="return confirm('Are you sure you want to delete this answer?');" class="inline-block">
                @csrf
                @method('DELETE')
                <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">Delete</button>
            </form>
        </div>
        @endcan
        @endauth
    </div>

        @auth
        <div id="edit-answer-form-{{ $answer->id }}" class="hidden border p-4 rounded bg-gray-50 mb-4">
            <form action="{{ route('answers.update', $answer->id) }}" method="POST" class="space-y-2">
                @csrf
                @method('PATCH')

                <textarea name="content_body" rows="3" class="w-full border rounded p-2">{{ $answer->content->content_body }}</textarea>

                <div class="flex gap-2">
                    <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Save</button>
                    <button type="button" class="cancel-btn bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
                </div>
            </form>
        </div>
        @endauth
    </div>

    @empty
        <p class="text-gray-600">No answers yet.</p>
    @endforelse
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('answers-container');
    const form = document.getElementById('answer-form');

    // Event delegation for edit/cancel buttons
    container.addEventListener('click', (e) => {
        // Edit button
        if (e.target && e.target.id.startsWith('edit-answer-btn-')) {
            const answerId = e.target.id.replace('edit-answer-btn-', '');
            const display = document.getElementById('answer-' + answerId).querySelector('#display-answer-' + answerId);
            const formDiv = document.getElementById('edit-answer-form-' + answerId);

            display.classList.add('hidden');
            formDiv.classList.remove('hidden');
            e.target.classList.add('hidden');
        }

        // Cancel button
        if (e.target && e.target.classList.contains('cancel-btn')) {
            const formDiv = e.target.closest('div[id^="edit-answer-form-"]');
            const answerId = formDiv.id.replace('edit-answer-form-', '');
            const display = document.getElementById('answer-' + answerId).querySelector('#display-answer-' + answerId);
            const editBtn = document.getElementById('edit-answer-btn-' + answerId);

            formDiv.classList.add('hidden');
            display.classList.remove('hidden');
            editBtn.classList.remove('hidden');
        }
    });

    // AJAX answer submission
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = new FormData(form);

        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                'Accept': 'application/json'
            },
            body: data
        });

        const json = await res.json();
        container.insertAdjacentHTML('afterbegin', json.answer_html);
        form.reset();
    });
});
</script>

@endsection
