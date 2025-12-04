@extends('layouts.app')

@section('content')
    {{-- Flash Success Message --}}
    @if (session('success'))
        <div class="mb-6 rounded-md bg-green-50 p-4 border border-green-200">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-green-800">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- AJAX message for updating questions (hidden by default) --}}
    <div id="js-success-message" class="hidden mb-6 rounded-md bg-green-50 p-4 border border-green-200">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <p id="js-success-text" class="text-sm font-medium text-green-800"></p>
            </div>
        </div>
    </div>

    {{-- Question --}}
    <div id="question-{{ $question->id }}" class="question-card bg-white border rounded shadow p-6 mb-6 relative">
        <h1 id="display-title-{{ $question->id }}" class="text-3xl font-bold mb-3">{{ $question->title }}</h1>
        <p id="display-body-{{ $question->id }}" class="mb-4 text-gray-700">{!! nl2br(e($question->content->content_body)) !!}</p>
        <p class="text-sm text-gray-500 mb-4">
            Author: {{ $question->content->author->username ?? 'Unknown' }} |
            Votes: {{ $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
        </p>
        <div class="tags flex flex-wrap gap-2">
            @foreach ($question->tags as $tag)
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
                    <form action="{{ route('questions.destroy', $question->id) }}" method="POST"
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

            <input type="text" name="title" value="{{ old('title', $question->title) }}"
                class="w-full border rounded p-2">

            <textarea name="content_body" rows="4" class="w-full border rounded p-2">{{ old('content_body', $question->content->content_body) }}</textarea>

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

    {{-- Create Answer --}}
    @auth
        @if (!$question->content->is_deleted)
            <div class="my-8">
                <form id="answer-form" action="{{ route('answers.store', $question->id) }}" method="POST" class="space-y-4">
                    <div class="flex flex-row justify-between items-center">
                        <h3 class="text-xl font-semibold mb-3">Your Answer</h3>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            Submit Answer
                        </button>
                    </div>
                    @csrf

                    <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your answer here..."></textarea>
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
        @forelse($question->answers as $answer)
            <div id="answer-{{ $answer->id }}">
                <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition relative">
                    {{-- Answer Body --}}
                    <p id="display-answer-{{ $answer->id }}" class="text-gray-700 mb-2">{!! nl2br(e($answer->content->content_body)) !!}</p>
                    
                    {{-- Answer Metadata --}}
                    <div class="flex items-center justify-between mt-2">
                        <p class="text-xs text-gray-500 mb-2">
                            Author: {{ $answer->content->author->username ?? 'Unknown' }} | 
                            Votes: {{ $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }} |
    
                            {{-- Answer Page Link --}}
                            <a href="{{ route('answers.show', $answer->id) }}" class="text-blue-600 hover:underline font-semibold ml-1">
                                View Discussion
                            </a>
                        </p>

                        {{-- Action Buttons --}}
                        <div class="flex gap-2 items-center">
                            @auth
                                {{-- Reply Button --}}
                                <button onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')" 
                                    class="bg-blue-600 text-white px-2 py-1 rounded text-sm hover:bg-blue-700 transition">
                                        Reply
                                </button>

                                @can('update', $answer)
                                    <button id="edit-answer-btn-{{ $answer->id }}"
                                        class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">
                                        Edit
                                    </button>
                                @endcan

                                @can('delete', $answer)
                                    <form action="{{ route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) }}"
                                        method="POST" class="inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">Delete</button>
                                    </form>
                                @endcan
                            @endauth
                        </div>
                    </div>
                </div>

                {{-- Hidden Edit Form --}}
                @auth
                    <div id="edit-answer-form-{{ $answer->id }}" class="hidden border p-4 rounded bg-gray-50 mb-4 mt-2">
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

                    {{-- Hidden Reply Form --}}
                    <div id="reply-answer-form-{{ $answer->id }}" class="hidden mt-2 ml-4 border p-3 rounded bg-gray-50">
                        <form action="{{ route('answers.comments.store', $answer->id) }}" method="POST">
                            @csrf
                            <textarea name="content_body" rows="2" class="w-full border rounded p-2 text-sm" placeholder="Write a reply..."></textarea>
                            <div class="flex justify-end mt-2 gap-2">
                                <button type="button" onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')" class="text-xs text-gray-500">Cancel</button>
                                <button type="submit" class="bg-blue-600 text-white text-xs px-3 py-1 rounded">Reply</button>
                            </div>
                        </form>
                    </div>
                @endauth

                {{-- Comments Section --}}
                @if($answer->comments && $answer->comments->count() > 0)
                    <div class="ml-8 mt-2 space-y-2 pl-4 border-l-2 border-gray-200">
                        @foreach($answer->comments as $comment)
                            @include('partials.comment', ['comment' => $comment])
                        @endforeach
                    </div>
                @endif
                {{-- End Comments --}}

            </div>
        @empty
            <p class="text-gray-600">No answers yet.</p>
        @endforelse
    </div>

    <script>

        function toggleReplyForm(id) {
        const form = document.getElementById(id);
        if (form) form.classList.toggle('hidden');
    }
    
        document.addEventListener('DOMContentLoaded', () => {
            const qEditBtn = document.getElementById('edit-btn-{{ $question->id }}');
            const qEditFormContainer = document.getElementById('edit-form-{{ $question->id }}');
            const qCard = document.getElementById('question-{{ $question->id }}');

            if (qEditBtn && qEditFormContainer) {
                const qCancelBtn = qEditFormContainer.querySelector('.cancel-btn');
                const qForm = qEditFormContainer.querySelector('form');
                const displayTitle = document.getElementById('display-title-{{ $question->id }}');
                const displayBody = document.getElementById('display-body-{{ $question->id }}');

                qEditBtn.addEventListener('click', () => {
                    qCard.classList.add('hidden');
                    qEditFormContainer.classList.remove('hidden');
                });

                qCancelBtn.addEventListener('click', () => {
                    qEditFormContainer.classList.add('hidden');
                    qCard.classList.remove('hidden');
                });

                if (qForm) {
                    qForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        handleAjaxSubmit(this, qEditFormContainer, qCard, displayBody, displayTitle);
                    });
                }
            }

            const container = document.getElementById('answers-container');
            container.addEventListener('click', (e) => {
                if (e.target && e.target.id.startsWith('edit-answer-btn-')) {
                    const answerId = e.target.id.replace('edit-answer-btn-', '');
                    const display = document.getElementById('answer-' + answerId).querySelector(
                        '#display-answer-' + answerId);
                    const formDiv = document.getElementById('edit-answer-form-' + answerId);

                    display.classList.add('hidden');
                    formDiv.classList.remove('hidden');
                    e.target.classList.add('hidden');
                }

                if (e.target && e.target.classList.contains('cancel-btn')) {
                    const formDiv = e.target.closest('div[id^="edit-answer-form-"]');
                    if (!formDiv) return;

                    const answerId = formDiv.id.replace('edit-answer-form-', '');
                    const display = document.getElementById('answer-' + answerId).querySelector(
                        '#display-answer-' + answerId);
                    const editBtn = document.getElementById('edit-answer-btn-' + answerId);

                    formDiv.classList.add('hidden');
                    display.classList.remove('hidden');
                    if (editBtn) editBtn.classList.remove('hidden');
                }

                if (e.target && e.target.tagName === 'BUTTON' && e.target.type === 'submit' && e.target
                    .closest('div[id^="edit-answer-form-"]')) {
                    const form = e.target.closest('form');
                    e.preventDefault();
                    const formDiv = form.closest('div[id^="edit-answer-form-"]');
                    const answerId = formDiv.id.replace('edit-answer-form-', '');
                    const display = document.getElementById('answer-' + answerId).querySelector(
                        '#display-answer-' + answerId);
                    handleAjaxSubmit(form, formDiv, display, display, null, document.getElementById(
                        'edit-answer-btn-' + answerId));
                }
            });

            // Delegated listener for DELETE forms
            container.addEventListener('submit', (e) => {
                const form = e.target;
                const methodInput = form.querySelector('input[name="_method"]');

                if (methodInput && methodInput.value === 'DELETE') {
                    if (!confirm('Are you sure you want to delete this answer?')) {
                        e.preventDefault(); // Prevent submission if user cancels
                        return;
                    }
                    e.preventDefault(); // Stop standard submit
                    handleAjaxDelete(form);
                }
            });

            const answerForm = document.getElementById('answer-form');
            if (answerForm) {
                answerForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const data = new FormData(answerForm);

                    try {
                        const res = await fetch(answerForm.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector(
                                    'meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: data
                        });

                        if (!res.ok) throw new Error('Network response was not ok');

                        const json = await res.json();
                        if (json.success) {
                            const newAnswerHtml = createAnswerHtml(json.data);
                            container.insertAdjacentHTML('afterbegin', newAnswerHtml);
                            answerForm.reset();
                            showSuccessMessage(json.message);
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('Error posting answer.');
                    }
                });
            }

            async function handleAjaxDelete(form) {
                const formData = new FormData(form);
                try {
                    const response = await fetch(form.action, {
                        method: 'POST', // Laravel handles DELETE via _method
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });

                    if (!response.ok) throw new Error('Network error');
                    const json = await response.json();

                    if (json.success) {
                        const data = json.data;
                        // Update UI
                        const answerId = data.id;
                        const answerContainer = document.getElementById('answer-' + answerId);
                        if (answerContainer) {
                            const displayBody = answerContainer.querySelector('#display-answer-' + answerId);
                            if (displayBody) displayBody.textContent = data.content_body;

                            // Remove buttons
                            const buttonsContainer = answerContainer.querySelector(
                                '.absolute.bottom-2.right-2');
                            if (buttonsContainer) buttonsContainer.remove();
                        }
                        showSuccessMessage(json.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error deleting answer.');
                }
            }

            function createAnswerHtml(data) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

                // Escape content for display (preserve newlines as <br>)
                const tempDiv = document.createElement('div');
                tempDiv.textContent = data.content_body;
                const safeContent = tempDiv.innerHTML.replace(/\n/g, '<br>');
                const safeRawContent = tempDiv.innerHTML; // For textarea

                // Edit button
                let editBtn = '';
                if (data.can_update) {
                    editBtn =
                        `<button id="edit-answer-btn-${data.id}" class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">Edit</button>`;
                }

                // Delete form
                let deleteForm = '';
                if (data.can_delete) {
                    deleteForm = `
                <form action="${data.delete_url}" method="POST" class="inline-block delete-answer-form">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">Delete</button>
                </form>
            `;
                }

                return `
            <div id="answer-${data.id}">
                <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition relative">
                    <p id="display-answer-${data.id}" class="text-gray-700 mb-2">${safeContent}</p>
                    <p class="text-xs text-gray-500">Author: ${data.author} | Votes: 0</p>
                    <div class="absolute bottom-2 right-2 flex gap-2">
                        ${editBtn}
                        ${deleteForm}
                    </div>
                </div>
                <div id="edit-answer-form-${data.id}" class="hidden border p-4 rounded bg-gray-50 mb-4">
                    <form action="${data.update_url}" method="POST" class="space-y-2">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="_method" value="PATCH">
                        <textarea name="content_body" rows="3" class="w-full border rounded p-2">${safeRawContent}</textarea>
                        <div class="flex gap-2">
                            <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Save</button>
                            <button type="button" class="cancel-btn bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
            }

            async function handleAjaxSubmit(form, containerToHide, elementToShow, bodyTextElement, titleElement =
                null, triggerBtn = null) {
                const formData = new FormData(form);
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    if (!response.ok) throw new Error('Network error');
                    const json = await response.json();

                    if (json.success) {
                        const payload = json.data;
                        if (titleElement && payload.title) titleElement.textContent = payload.title;

                        if (payload.body) {
                            const tempDiv = document.createElement('div');
                            tempDiv.textContent = payload.body;
                            bodyTextElement.innerHTML = tempDiv.innerHTML.replace(/\n/g, '<br>');
                        }

                        containerToHide.classList.add('hidden');
                        if (elementToShow.classList.contains('hidden')) elementToShow.classList.remove(
                            'hidden');
                        if (triggerBtn) triggerBtn.classList.remove('hidden');
                        showSuccessMessage(json.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error updating content.');
                }
            }

            function showSuccessMessage(message) {
                const successBox = document.getElementById('js-success-message');
                const successText = document.getElementById('js-success-text');

                successText.textContent = message;
                successBox.classList.remove('hidden');
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            }
        });
    </script>
@endsection
