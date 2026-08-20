@extends('community.layout')

@section('title', 'Start a Discussion')

@section('content')
    <section class="community-compose-page">
        <header class="community-page-heading">
            <a href="{{ route('community.index') }}">← Community</a>
            <p class="community-eyebrow">New discussion</p>
            <h1>Bring your question, idea, or win to the table.</h1>
            <p>Give the community enough context to respond with something genuinely useful.</p>
        </header>

        @include('community.threads._form')
    </section>
@endsection
