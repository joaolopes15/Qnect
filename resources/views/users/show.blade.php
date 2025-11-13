@extends('layouts.app')

@section('content')

<div class="container">
    <h1>Perfil de {{ $user->username }}</h1>

    <p><strong>Email:</strong> {{ $user->email }}</p>
    <p><strong>Membro desde:</strong> {{ $user->registration_date }}</p>

    <hr>

    <h2>Perguntas de {{ $user->username }}:</h2>

    <ul>
        @forelse ($user->content as $item)

            @if ($item->question)
                <li>{{ $item->question->title }}</li>
            @endif

        @empty
            <li>Este utilizador ainda não publicou conteúdo.</li>
        @endforelse
    </ul>

</div>

@endsection