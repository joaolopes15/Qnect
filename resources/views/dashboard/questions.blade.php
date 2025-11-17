@extends('layouts.app')

@section('content')
<div class="container">
    <h1>As Minhas Perguntas</h1>
    
    @forelse ($questions as $question)
        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body">
                <h5 class="card-title">{{ $question->title }}</h5>
                <p class="card-text" style="margin-top: 10px;">{{ $question->content->content_body }}</p>
                
                <span class="badge bg-primary">
                    {{ $question->answers_count }} Respostas
                </span>
                <span class="badge bg-secondary" style="margin-left: 5px;">
                    {{ $question->content->votes_count }} Votos
                </span>
            </div>
        </div>
    @empty
        <p>Ainda não fizeste nenhuma pergunta.</p>
    @endforelse
</div>
@endsection