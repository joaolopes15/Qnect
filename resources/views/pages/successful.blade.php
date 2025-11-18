@extends('layouts.app')

@section('content')
<section>
    <p>Login successful!</p>
    <p>Hello, {{ Auth::user()->username }}!</p>
</section>

@endsection