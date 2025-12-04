@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-6">

    {{-- CARTÃO DA RESPOSTA (Estilo Dashboard) --}}
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-400 mb-8">
        
        {{-- Cabeçalho Cinzento (O contexto da pergunta) --}}
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-400 text-sm text-gray-700">
            Answer to question: 
            <a href="{{ route('questions.show', $answer->question->id) }}" class="font-bold text-blue-600 hover:text-blue-800 hover:underline">
                {{ $answer->question->title }}
            </a>
        </div>

        {{-- Corpo do Cartão --}}
        <div class="p-6">
            {{-- Texto da Resposta --}}
            <div class="text-gray-900 text-lg leading-relaxed mb-6">
                {!! nl2br(e($answer->content->content_body)) !!}
            </div>

            {{-- Metadados (Rodapé interno) --}}
            <div class="flex items-center justify-between border-t border-gray-200 pt-4 text-sm text-gray-500">
                <div class="flex items-center gap-1">
                    <span>
                        Author: <span class="text-gray-500">{{ $answer->content->author->username ?? 'Unknown' }}</span>
                    </span>
                    <span>|</span>
                    <span>
                        Votes: 
                        @php
                            $score = $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
                        @endphp
                        <span class="{{ $score >= 0 ? 'text-gray-500' : 'text-gray-500' }}">
                            {{ $score }}
                        </span>
                    </span>
                </div>
                
                {{-- Data --}}
                <span>Posted on: {{ \Carbon\Carbon::parse($answer->content->creation_date)->format('M d, Y') }}</span>
            </div>
        </div>
    </div>

    {{-- FORMULÁRIO PARA NOVO COMENTÁRIO --}}
    @auth
        <div class="mb-8">
            <h3 class="text-lg font-bold text-gray-900 mb-3">Leave a Comment</h3>
            <form action="{{ route('answers.comments.store', $answer->id) }}" method="POST" class="bg-gray-50 p-4 rounded border border-gray-300">
                @csrf
                <textarea name="content_body" rows="3" class="w-full border rounded p-2 focus:ring focus:ring-blue-200 focus:border-blue-400 outline-none" placeholder="Add a comment to this answer..."></textarea>
                <div class="flex justify-end mt-2">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition">
                        Post Comment
                    </button>
                </div>
            </form>
        </div>
    @endauth

    {{-- LISTA DE COMENTÁRIOS EXISTENTES --}}
    <div>
        <h3 class="text-xl font-bold text-gray-900 mb-4">{{ $answer->comments->count() }} Comments</h3>
        
        <div class="space-y-4">
            @forelse($answer->comments as $comment)
                @include('partials.comment', ['comment' => $comment])
            @empty
                <div class="text-gray-500 italic p-4 border border-dashed rounded">No comments yet.</div>
            @endforelse
        </div>
    </div>

</div>

<script>
    function toggleReplyForm(id) {
        const form = document.getElementById(id);
        if (form) form.classList.toggle('hidden');
    }
</script>
@endsection