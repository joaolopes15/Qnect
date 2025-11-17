@extends('layouts.app')

@section('content')
<div class="container">
    <h1>As Minhas Respostas</h1>
    
    @forelse ($answers as $answer)
        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-header">
                Resposta a: {{ $answer->question->title }}
            </div>
            <div class="card-body">
                <p class="card-text">{{ $answer->content->content_body }}</p>
                
                <span class="badge bg-primary">
                    {{ $answer->comments_count }} Comentários
                </span>
                <span class="badge bg-secondary" style="margin-left: 5px;">
                    {{ $answer->content->votes_count }} Votos
                </span>
            </div>
        </div>
    @empty
        <p>Ainda não deste nenhuma resposta.</p>
    @endforelse
</div>
@endsection