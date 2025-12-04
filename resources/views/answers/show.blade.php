@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">

    {{-- Breadcrumb --}}
    <div class="mb-6">
        <a href="{{ route('questions.show', $answer->question->id) }}" 
           class="inline-flex items-center text-sm text-gray-500 hover:text-blue-600 transition-colors">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Question: <span class="font-semibold ml-1">{{ $answer->question->title }}</span>
        </a>
    </div>

    {{-- Mensagens de Sucesso/Erro --}}
    @if (session('success'))
        <div class="mb-6 rounded-md bg-green-50 p-4 border border-green-200 text-green-700 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-md bg-red-50 p-4 border border-red-200 text-red-700 text-sm">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Cartão da Resposta Principal --}}
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-400 mb-8">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-800">Answer Context</h2>
            <div class="text-sm text-gray-500">
                Posted on {{ $answer->content->creation_date->format('M d, Y') }}
            </div>
        </div>

        <div class="p-6">
            {{-- VISUALIZAÇÃO DA RESPOSTA --}}
            <div id="answer-display-body" class="text-gray-900 text-lg leading-relaxed mb-6">
                {!! nl2br(e($answer->content->content_body)) !!}
            </div>

            {{-- FORMULÁRIO DE EDIÇÃO (Escondido por defeito) --}}
            @can('update', $answer)
                <div id="answer-edit-form" class="hidden mb-6">
                    <form action="{{ route('answers.update', $answer->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <textarea name="content_body" rows="5" class="w-full border-gray-300 rounded-lg p-3 text-base focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition mb-3">{{ $answer->content->content_body }}</textarea>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleEditAnswer()" class="bg-gray-200 text-gray-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-gray-300 transition">Cancel</button>
                            <button type="submit" class="bg-green-600 text-white px-3 py-1.5 rounded text-sm font-medium hover:bg-green-700 transition">Save Changes</button>
                        </div>
                    </form>
                </div>
            @endcan

            {{-- RODAPÉ (Autor, Votos, Ações) --}}
            <div class="flex items-center justify-between border-t border-gray-100 pt-4 text-sm text-gray-500">
                
                {{-- Esquerda: Autor e Votos --}}
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-gray-700">
                            {{ $answer->content->author->username ?? 'Unknown' }}
                        </span>
                    </div>
                    <span class="text-gray-300">|</span>
                    <span class="flex items-center gap-1">
                        <span class="font-bold text-gray-800">{{ $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}</span> Votes
                    </span>
                </div>

                {{-- Direita: Botões de Ação --}}
                <div class="flex items-center gap-2">
                    @can('update', $answer)
                        <button onclick="toggleEditAnswer()" class="bg-gray-200 text-gray-700 px-3 py-1 rounded text-xs hover:bg-gray-300 transition font-medium">
                            Edit
                        </button>
                    @endcan

                    @can('delete', $answer)
                        <form action="{{ route('answers.destroy', ['question' => $answer->question->id, 'answer' => $answer->id]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this answer?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-xs hover:bg-red-600 transition font-medium">
                                Delete
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Discussão / Comentários --}}
    <div class="border-t border-gray-200 pt-8">
        <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
            Discussion 
            <span class="bg-gray-100 text-gray-600 text-sm py-0.5 px-2 rounded-full">{{ $answer->comments->count() }}</span>
        </h3>

        {{-- Formulário Raiz --}}
        @auth
            <div class="mb-8 flex gap-4">
                <div class="flex-grow">
                    <form action="{{ route('answers.comments.store', $answer->id) }}" method="POST">
                        @csrf
                        <div class="relative">
                            <textarea name="content_body" rows="3" class="w-full border-gray-300 rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition" placeholder="Add a comment to this answer..." required></textarea>
                            <button type="submit" class="absolute bottom-3 right-3 bg-blue-600 text-white px-4 py-1.5 rounded-md text-xs font-semibold hover:bg-blue-700 transition shadow-sm">
                                Post Comment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endauth

        {{-- Lista de Comentários --}}
        <div class="space-y-6">
            @forelse($answer->comments as $comment)
                @include('partials.comment', ['comment' => $comment])
            @empty
                <div class="text-center py-10 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                    <p class="text-gray-500">No comments yet. Be the first to join the discussion!</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
    function toggleEditAnswer() {
        const display = document.getElementById('answer-display-body');
        const form = document.getElementById('answer-edit-form');
        if (display && form) {
            display.classList.toggle('hidden');
            form.classList.toggle('hidden');
        }
    }


    function toggleReplyForm(id) {
        const form = document.getElementById(id);
        if (form) {
            form.classList.toggle('hidden');
            if (!form.classList.contains('hidden')) {
                const textarea = form.querySelector('textarea');
                if(textarea) textarea.focus();
            }
        }
    }
    
    function toggleEditComment(id) {
        const body = document.getElementById(`comment-body-${id}`);
        const form = document.getElementById(`edit-comment-form-${id}`);
        if (body && form) {
            body.classList.toggle('hidden');
            form.classList.toggle('hidden');
        }
    }
</script>
@endsection