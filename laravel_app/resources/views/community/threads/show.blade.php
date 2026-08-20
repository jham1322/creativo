@extends('community.layout')

@section('title', $thread->title)

@section('content')
    <div class="community-thread-page">
        <section class="community-thread-column">
            <nav class="community-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('community.index') }}">Community</a>
                <span>›</span>
                <a href="{{ route('community.categories.show', $thread->category) }}">{{ $thread->category->name }}</a>
            </nav>

            <article class="community-post community-original-post">
                <header class="community-post-header">
                    <div class="community-post-author">
                        <span class="community-avatar {{ $thread->is_admin ? 'is-admin' : '' }}">{{ mb_strtoupper(mb_substr($thread->authorLabel(), 0, 1)) }}</span>
                        <div>
                            <strong>{{ $thread->authorLabel() }}</strong>
                            @if ($thread->is_admin)
                                <span class="community-mentor-badge">CreativeQuad Mentor</span>
                            @endif
                            <small>Posted {{ $thread->created_at->diffForHumans() }} @if($thread->updated_at->gt($thread->created_at->addMinute())) • edited @endif</small>
                        </div>
                    </div>
                    <div class="community-post-states">
                        @if ($thread->is_pinned)<span class="community-state-pill is-pinned">Pinned</span>@endif
                        @if ($thread->accepted_reply_id)<span class="community-state-pill is-solved">✓ Solved</span>@endif
                        @if ($thread->is_locked)<span class="community-state-pill">Locked</span>@endif
                    </div>
                </header>

                <div class="community-post-category">{{ $thread->category->name }}</div>
                <h1>{{ $thread->title }}</h1>
                <div class="community-markdown">
                    {!! \App\Support\CommunityMarkdown::render($thread->body) !!}
                </div>

                @if ($thread->images->isNotEmpty())
                    <div class="community-image-grid">
                        @foreach ($thread->images as $image)
                            <a href="{{ route('community.images.show', $image) }}" target="_blank" rel="noopener">
                                <img src="{{ route('community.images.show', $image) }}" alt="{{ $image->original_name }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif

                <footer class="community-post-footer">
                    <span>{{ $thread->replies()->count() }} {{ Str::plural('reply', $thread->replies()->count()) }}</span>
                    <div>
                        @if ($canEditThread)
                            <a href="{{ route('community.threads.edit', $thread) }}">Edit</a>
                            <form method="POST" action="{{ route('community.threads.destroy', $thread) }}" data-confirm="Remove this discussion? It can be restored by an admin.">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Remove</button>
                            </form>
                        @elseif (! $communityIsAdmin)
                            <details class="community-report-menu">
                                <summary>Report</summary>
                                <form method="POST" action="{{ route('community.threads.report', $thread) }}">
                                    @csrf
                                    <strong>Report discussion</strong>
                                    <select name="reason" required>
                                        <option value="">Choose a reason</option>
                                        <option value="spam">Spam</option>
                                        <option value="harassment">Harassment</option>
                                        <option value="unsafe">Unsafe or sensitive content</option>
                                        <option value="off_topic">Off topic</option>
                                        <option value="other">Other</option>
                                    </select>
                                    <textarea name="explanation" rows="3" maxlength="1000" placeholder="Optional details"></textarea>
                                    <button type="submit">Send report</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </footer>
            </article>

            <div class="community-replies-heading">
                <div>
                    <p class="community-eyebrow">Conversation</p>
                    <h2>{{ $thread->replies()->count() }} {{ Str::plural('response', $thread->replies()->count()) }}</h2>
                </div>
                @if ($thread->accepted_reply_id)
                    <span>✓ A solution was accepted</span>
                @endif
            </div>

            <div class="community-replies">
                @forelse ($replies as $reply)
                    @php($canEditReply = $communityIsAdmin || (auth()->check() && $reply->user_id === auth()->id()))
                    <article
                        id="reply-{{ $reply->id }}"
                        class="community-post community-reply {{ $thread->accepted_reply_id === $reply->id ? 'is-solution' : '' }}"
                    >
                        @if ($thread->accepted_reply_id === $reply->id)
                            <div class="community-solution-banner"><span>✓</span> Accepted solution</div>
                        @endif
                        <header class="community-post-header">
                            <div class="community-post-author">
                                <span class="community-avatar {{ $reply->is_admin ? 'is-admin' : '' }}">{{ mb_strtoupper(mb_substr($reply->authorLabel(), 0, 1)) }}</span>
                                <div>
                                    <strong>{{ $reply->authorLabel() }}</strong>
                                    @if ($reply->is_admin)
                                        <span class="community-mentor-badge">CreativeQuad Mentor</span>
                                    @endif
                                    <small>
                                        Replied {{ $reply->created_at->diffForHumans() }}
                                        @if ($reply->edited_at) • edited {{ $reply->edited_at->diffForHumans() }} @endif
                                    </small>
                                </div>
                            </div>
                            <span class="community-reply-number">#{{ ($replies->currentPage() - 1) * $replies->perPage() + $loop->iteration }}</span>
                        </header>

                        <div class="community-markdown">
                            {!! \App\Support\CommunityMarkdown::render($reply->body) !!}
                        </div>

                        @if ($reply->images->isNotEmpty())
                            <div class="community-image-grid">
                                @foreach ($reply->images as $image)
                                    <a href="{{ route('community.images.show', $image) }}" target="_blank" rel="noopener">
                                        <img src="{{ route('community.images.show', $image) }}" alt="{{ $image->original_name }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <footer class="community-post-footer">
                            <div>
                                @if ($canEditThread)
                                    <form method="POST" action="{{ route('community.threads.solve', $thread) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="reply_id" value="{{ $thread->accepted_reply_id === $reply->id ? '' : $reply->id }}">
                                        <button type="submit">{{ $thread->accepted_reply_id === $reply->id ? 'Remove solution' : 'Mark as solution' }}</button>
                                    </form>
                                @endif
                            </div>
                            <div>
                                @if ($canEditReply)
                                    <a href="{{ route('community.replies.edit', $reply) }}">Edit</a>
                                    <form method="POST" action="{{ route('community.replies.destroy', $reply) }}" data-confirm="Remove this reply?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Remove</button>
                                    </form>
                                @elseif (! $communityIsAdmin)
                                    <details class="community-report-menu">
                                        <summary>Report</summary>
                                        <form method="POST" action="{{ route('community.replies.report', $reply) }}">
                                            @csrf
                                            <strong>Report reply</strong>
                                            <select name="reason" required>
                                                <option value="">Choose a reason</option>
                                                <option value="spam">Spam</option>
                                                <option value="harassment">Harassment</option>
                                                <option value="unsafe">Unsafe content</option>
                                                <option value="off_topic">Off topic</option>
                                                <option value="other">Other</option>
                                            </select>
                                            <textarea name="explanation" rows="3" maxlength="1000" placeholder="Optional details"></textarea>
                                            <button type="submit">Send report</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </footer>
                    </article>
                @empty
                    <div class="community-empty community-empty-compact">
                        <h2>No replies yet</h2>
                        <p>Start the conversation with a clear, constructive response.</p>
                    </div>
                @endforelse
            </div>

            @if ($replies->hasPages())
                <div class="community-pagination">{{ $replies->links() }}</div>
            @endif

            @if (! $thread->is_locked || $communityIsAdmin)
                <section class="community-reply-composer">
                    <div class="community-reply-composer-head">
                        <span class="community-avatar {{ $communityIsAdmin ? 'is-admin' : '' }}">{{ mb_strtoupper(mb_substr($communityActorName, 0, 1)) }}</span>
                        <div>
                            <p class="community-eyebrow">Join the conversation</p>
                            <h2>Reply as {{ $communityActorName }}</h2>
                        </div>
                    </div>
                    <form
                        method="POST"
                        action="{{ route('community.replies.store', $thread) }}"
                        enctype="multipart/form-data"
                        data-community-composer
                    >
                        @csrf
                        <textarea name="body" rows="7" maxlength="20000" placeholder="Write a helpful reply. Markdown and code blocks are supported." required>{{ old('body') }}</textarea>
                        <div class="community-reply-tools">
                            <label data-community-upload>
                                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-community-images>
                                <span>＋ Add screenshots</span>
                                <small data-community-upload-state>Up to 3 images</small>
                            </label>
                            <button type="submit">Post reply <span>→</span></button>
                        </div>
                    </form>
                </section>
            @else
                <div class="community-locked-notice"><span>⌁</span><div><strong>This discussion is locked.</strong><p>It remains available as a reference, but new replies are closed.</p></div></div>
            @endif
        </section>

        <aside class="community-thread-rail">
            <article class="community-rail-card">
                <p class="community-eyebrow">Discussion details</p>
                <dl class="community-detail-list">
                    <div><dt>Category</dt><dd><a href="{{ route('community.categories.show', $thread->category) }}">{{ $thread->category->name }}</a></dd></div>
                    <div><dt>Started</dt><dd>{{ $thread->created_at->format('M j, Y') }}</dd></div>
                    <div><dt>Last activity</dt><dd>{{ optional($thread->last_activity_at ?: $thread->updated_at)->diffForHumans() }}</dd></div>
                    <div><dt>Status</dt><dd>{{ $thread->accepted_reply_id ? 'Solved' : ($thread->is_locked ? 'Locked' : 'Open') }}</dd></div>
                </dl>
            </article>

            <article class="community-rail-card community-code-tip">
                <span>&lt;/&gt;</span>
                <p class="community-eyebrow">Code tip</p>
                <h2>Make errors readable</h2>
                <p>Wrap longer errors or commands in three backticks so spacing and line breaks stay intact.</p>
            </article>
        </aside>
    </div>
@endsection
