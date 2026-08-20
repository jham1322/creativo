@extends('community.layout')

@section('title', $selectedCategory?->name ?? 'Student Community')

@section('content')
    <div class="community-home">
        <section class="community-feed">
            <header class="community-feed-header">
                <div>
                    <p class="community-eyebrow">{{ $selectedCategory ? 'Category' : 'CreativeQuad Commons' }}</p>
                    <h1>{{ $selectedCategory?->name ?? 'Build in public. Learn together.' }}</h1>
                    <p>{{ $selectedCategory?->description ?? 'Ask questions, share your progress, and get practical help from your mentor and fellow vibe coders.' }}</p>
                </div>
                <a href="{{ route('community.threads.create', $selectedCategory ? ['category' => $selectedCategory->id] : []) }}" class="community-primary-button">
                    <span>＋</span> Start a discussion
                </a>
            </header>

            <div class="community-toolbar">
                <form action="{{ $selectedCategory ? route('community.categories.show', $selectedCategory) : route('community.index') }}" method="GET" class="community-search">
                    <span aria-hidden="true">⌕</span>
                    <label for="community-search" class="sr-only">Search discussions</label>
                    <input id="community-search" type="search" name="q" value="{{ $search }}" placeholder="Search questions, errors, tools...">
                    @if ($filter)
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                </form>
                <div class="community-filters" aria-label="Discussion filters">
                    <a href="{{ request()->fullUrlWithQuery(['filter' => null, 'page' => null]) }}" class="{{ $filter === '' ? 'is-active' : '' }}">Recent</a>
                    <a href="{{ request()->fullUrlWithQuery(['filter' => 'unanswered', 'page' => null]) }}" class="{{ $filter === 'unanswered' ? 'is-active' : '' }}">Unanswered</a>
                    <a href="{{ request()->fullUrlWithQuery(['filter' => 'solved', 'page' => null]) }}" class="{{ $filter === 'solved' ? 'is-active' : '' }}">Solved</a>
                </div>
            </div>

            <div class="community-thread-list">
                @forelse ($threads as $thread)
                    <article class="community-thread-card {{ $thread->is_pinned ? 'is-pinned' : '' }}">
                        <div class="community-thread-vote" aria-label="{{ $thread->replies_count }} replies">
                            <strong>{{ $thread->replies_count }}</strong>
                            <small>{{ Str::plural('reply', $thread->replies_count) }}</small>
                        </div>
                        <div class="community-thread-copy">
                            <div class="community-thread-meta">
                                <a href="{{ route('community.categories.show', $thread->category) }}" class="community-category-pill">{{ $thread->category->name }}</a>
                                @if ($thread->is_pinned)
                                    <span class="community-state-pill is-pinned">Pinned</span>
                                @endif
                                @if ($thread->accepted_reply_id)
                                    <span class="community-state-pill is-solved">✓ Solved</span>
                                @elseif ($thread->is_locked)
                                    <span class="community-state-pill">Locked</span>
                                @endif
                            </div>
                            <h2><a href="{{ route('community.threads.show', $thread) }}">{{ $thread->title }}</a></h2>
                            <p>{{ Str::limit(strip_tags($thread->body), 190) }}</p>
                            <div class="community-thread-author">
                                <span class="community-mini-avatar {{ $thread->is_admin ? 'is-admin' : '' }}">{{ mb_strtoupper(mb_substr($thread->authorLabel(), 0, 1)) }}</span>
                                <span>
                                    {{ $thread->authorLabel() }}
                                    @if ($thread->is_admin)
                                        <b>Mentor</b>
                                    @endif
                                </span>
                                <small>• {{ optional($thread->last_activity_at ?: $thread->created_at)->diffForHumans() }}</small>
                            </div>
                        </div>
                        <a href="{{ route('community.threads.show', $thread) }}" class="community-thread-arrow" aria-label="Open {{ $thread->title }}">→</a>
                    </article>
                @empty
                    <div class="community-empty">
                        <span>⌕</span>
                        <h2>No discussions found</h2>
                        <p>Try a different search or be the first to start a conversation here.</p>
                        <a href="{{ route('community.threads.create') }}">Start a discussion</a>
                    </div>
                @endforelse
            </div>

            @if ($threads->hasPages())
                <div class="community-pagination">{{ $threads->links() }}</div>
            @endif
        </section>

        <aside class="community-rail">
            <article class="community-rail-card community-progress-card">
                <p class="community-eyebrow">Community pulse</p>
                <div class="community-stat-grid">
                    <div><strong>{{ number_format($communityStats['threads']) }}</strong><span>Discussions</span></div>
                    <div><strong>{{ number_format($communityStats['replies']) }}</strong><span>Replies</span></div>
                    <div><strong>{{ number_format($communityStats['solved']) }}</strong><span>Solved</span></div>
                </div>
            </article>

            <article class="community-rail-card">
                <div class="community-rail-heading">
                    <div>
                        <p class="community-eyebrow">Start strong</p>
                        <h2>Ask a useful question</h2>
                    </div>
                    <span>?</span>
                </div>
                <ol class="community-tip-list">
                    <li><b>1</b><span>Explain what you expected.</span></li>
                    <li><b>2</b><span>Paste the exact error in a code block.</span></li>
                    <li><b>3</b><span>Share what you already tried.</span></li>
                </ol>
            </article>

            @if ($topContributors->isNotEmpty())
                <article class="community-rail-card">
                    <p class="community-eyebrow">Helpful builders</p>
                    <h2>Top contributors</h2>
                    <div class="community-contributors">
                        @foreach ($topContributors as $contributor)
                            <div>
                                <span class="community-mini-avatar">{{ mb_strtoupper(mb_substr($contributor->username ?: $contributor->name, 0, 1)) }}</span>
                                <p><strong>{{ $contributor->username ?: $contributor->name }}</strong><small>{{ $contributor->community_replies_count }} helpful replies</small></p>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endif

            @unless ($communityIsAdmin)
                <article class="community-rail-card community-preferences">
                    <p class="community-eyebrow">Email alerts</p>
                    <h2>Stay in the loop</h2>
                    <form method="POST" action="{{ route('community.preferences.update') }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="community_email_notifications" value="0">
                        <label>
                            <input
                                type="checkbox"
                                name="community_email_notifications"
                                value="1"
                                @checked(auth()->user()->community_email_notifications)
                                onchange="this.form.submit()"
                            >
                            <span>Email me when someone replies to my discussion.</span>
                        </label>
                    </form>
                </article>
            @endunless
        </aside>
    </div>
@endsection
