@extends('community.layout')

@section('title', 'Edit Discussion')

@section('content')
    <section class="community-compose-page">
        <header class="community-page-heading">
            <a href="{{ route('community.threads.show', $thread) }}">← Back to discussion</a>
            <p class="community-eyebrow">Edit discussion</p>
            <h1>Make your post clearer.</h1>
            <p>Update the details or screenshots while keeping the conversation easy to follow.</p>
        </header>

        @include('community.threads._form')
    </section>
@endsection
