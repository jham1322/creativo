@extends('community.layout')

@section('title', 'Edit Reply')

@section('content')
    <section class="community-compose-page">
        <header class="community-page-heading">
            <a href="{{ route('community.threads.show', $reply->thread) }}#reply-{{ $reply->id }}">← Back to discussion</a>
            <p class="community-eyebrow">Edit response</p>
            <h1>Refine your reply.</h1>
            <p>Keep the answer clear for the original poster and future students.</p>
        </header>

        <form
            method="POST"
            action="{{ route('community.replies.update', $reply) }}"
            enctype="multipart/form-data"
            class="community-composer-card"
            data-community-composer
        >
            @csrf
            @method('PUT')

            <label class="community-field">
                <span>Your reply</span>
                <textarea name="body" rows="14" minlength="2" maxlength="20000" data-community-textarea required>{{ old('body', $reply->body) }}</textarea>
                <div class="community-format-help">
                    <span>Markdown supported</span>
                    <code>**bold**</code>
                    <code>```code block```</code>
                </div>
            </label>

            @if ($reply->images->isNotEmpty())
                <fieldset class="community-existing-images">
                    <legend>Current screenshots</legend>
                    <div>
                        @foreach ($reply->images as $image)
                            <label>
                                <img src="{{ route('community.images.show', $image) }}" alt="{{ $image->original_name }}">
                                <span><input type="checkbox" name="remove_images[]" value="{{ $image->id }}"> Remove</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <label class="community-upload" data-community-upload>
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-community-images>
                <span class="community-upload-icon">＋</span>
                <span><strong>Add screenshots</strong><small>Up to 3 JPG, PNG, or WebP images • 5 MB each</small></span>
                <span class="community-upload-state" data-community-upload-state>Choose files</span>
            </label>

            <div class="community-composer-actions">
                <a href="{{ route('community.threads.show', $reply->thread) }}#reply-{{ $reply->id }}">Cancel</a>
                <button type="submit">Save reply <span>→</span></button>
            </div>
        </form>
    </section>
@endsection
