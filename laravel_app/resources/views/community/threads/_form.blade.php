@php($editing = isset($thread))
<form
    method="POST"
    action="{{ $editing ? route('community.threads.update', $thread) : route('community.threads.store') }}"
    enctype="multipart/form-data"
    class="community-composer-card"
    data-community-composer
>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <label class="community-field">
        <span>Category</span>
        <select name="category_id" required>
            <option value="">Choose the best place for this discussion</option>
            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    @selected((string) old('category_id', $thread->category_id ?? request('category')) === (string) $category->id)
                >
                    {{ $category->name }}{{ $category->admin_only_posting ? ' • Mentor only' : '' }}
                </option>
            @endforeach
        </select>
    </label>

    <label class="community-field">
        <span>Discussion title</span>
        <input
            type="text"
            name="title"
            value="{{ old('title', $thread->title ?? '') }}"
            minlength="8"
            maxlength="160"
            placeholder="Example: My Laravel deployment shows a 500 error"
            required
        >
        <small>Be specific so the right people can help quickly.</small>
    </label>

    <label class="community-field">
        <span>Details</span>
        <textarea
            name="body"
            rows="14"
            minlength="20"
            maxlength="30000"
            placeholder="What are you trying to do? What happened? What did you already try?"
            data-community-textarea
            required
        >{{ old('body', $thread->body ?? '') }}</textarea>
        <div class="community-format-help">
            <span>Markdown supported</span>
            <code>**bold**</code>
            <code>`inline code`</code>
            <code>```code block```</code>
        </div>
    </label>

    @if ($editing && $thread->images->isNotEmpty())
        <fieldset class="community-existing-images">
            <legend>Current screenshots</legend>
            <div>
                @foreach ($thread->images as $image)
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

    <div class="community-safety-note">
        <span>!</span>
        <p><strong>Keep credentials private.</strong> Remove passwords, API keys, customer data, and `.env` values before posting.</p>
    </div>

    <div class="community-composer-actions">
        <a href="{{ $editing ? route('community.threads.show', $thread) : route('community.index') }}">Cancel</a>
        <button type="submit">{{ $editing ? 'Save changes' : 'Publish discussion' }} <span>→</span></button>
    </div>
</form>
