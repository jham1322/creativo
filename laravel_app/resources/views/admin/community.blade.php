<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.meta-head', [
            'title' => 'Community Admin | CreativeQuad',
            'description' => 'Private moderation dashboard for the CreativeQuad student community.',
            'robots' => 'noindex,nofollow',
            'canonical' => route('admin.community.index'),
        ])
        <style>html,body{background:#020f18;color:#f4f8ff}</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,700|inter:400,500,600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <main class="relative min-h-screen overflow-hidden bg-background">
            <div class="pointer-events-none absolute inset-0 page-aura" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 hero-grid opacity-[0.03]" aria-hidden="true"></div>

            <section class="relative mx-auto max-w-[1500px] px-6 py-10">
                <header class="admin-topbar">
                    <div>
                        <p class="text-sm font-medium uppercase tracking-[0.24em] text-primary">Community Admin</p>
                        <h1 class="display-title mt-3 text-balance text-3xl font-semibold tracking-tight text-foreground md:text-5xl">
                            Keep the student commons useful and welcoming
                        </h1>
                        <p class="mt-4 max-w-3xl text-base leading-8 text-muted-foreground">
                            Review reports, guide discussions, organize categories, and respond as the CreativeQuad Mentor.
                        </p>
                    </div>
                    <div class="admin-topbar-actions">
                        <div class="admin-chip">Logged in as {{ $adminEmail }}</div>
                        <a href="{{ route('community.index') }}" class="admin-action-button admin-action-button-primary">Open community</a>
                        <a href="{{ route('admin.dashboard') }}" class="admin-ghost-button">Course admin</a>
                    </div>
                </header>

                @if (session('admin_status'))
                    <div class="community-flash mt-6" role="status"><span>✓</span>{{ session('admin_status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="community-errors mt-6" role="alert">
                        <strong>Please check the following:</strong>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <section class="admin-metrics-grid community-admin-metrics">
                    <article class="admin-metric-card"><p class="admin-metric-label">Discussions</p><h2 class="admin-metric-value">{{ number_format($metrics['threads']) }}</h2><p class="admin-metric-meta">Visible student and mentor threads</p></article>
                    <article class="admin-metric-card"><p class="admin-metric-label">Replies</p><h2 class="admin-metric-value">{{ number_format($metrics['replies']) }}</h2><p class="admin-metric-meta">Community responses shared</p></article>
                    <article class="admin-metric-card"><p class="admin-metric-label">Unanswered</p><h2 class="admin-metric-value">{{ number_format($metrics['unanswered']) }}</h2><p class="admin-metric-meta">Questions that may need help</p></article>
                    <article class="admin-metric-card {{ $metrics['reports'] ? 'has-alert' : '' }}"><p class="admin-metric-label">Open reports</p><h2 class="admin-metric-value">{{ number_format($metrics['reports']) }}</h2><p class="admin-metric-meta">Items waiting for moderation</p></article>
                </section>

                <section class="admin-panel mt-6">
                    <div class="admin-panel-head">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-primary">Moderation Queue</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-foreground">Reported content</h2>
                        </div>
                        <div class="community-admin-tabs">
                            <a href="{{ route('admin.community.index', ['status' => 'open']) }}" class="{{ request('status', 'open') === 'open' ? 'is-active' : '' }}">Open</a>
                            <a href="{{ route('admin.community.index', ['status' => 'resolved']) }}" class="{{ request('status') === 'resolved' ? 'is-active' : '' }}">Resolved</a>
                            <a href="{{ route('admin.community.index', ['status' => 'dismissed']) }}" class="{{ request('status') === 'dismissed' ? 'is-active' : '' }}">Dismissed</a>
                        </div>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Reported by</th><th>Content</th><th>Reason</th><th>Details</th><th>Submitted</th><th>Action</th></tr></thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td>{{ $report->reporter?->username ?: $report->reporter?->email ?: 'Student' }}</td>
                                        <td>
                                            @if ($report->reportable instanceof \App\Models\CommunityThread)
                                                <a href="{{ route('community.threads.show', $report->reportable) }}" class="community-admin-link" target="_blank">Thread: {{ Str::limit($report->reportable->title, 45) }}</a>
                                            @elseif ($report->reportable instanceof \App\Models\CommunityReply)
                                                <a href="{{ route('community.threads.show', $report->reportable->thread) }}#reply-{{ $report->reportable->id }}" class="community-admin-link" target="_blank">Reply in {{ Str::limit($report->reportable->thread->title, 38) }}</a>
                                            @else
                                                <span class="text-muted-foreground">Content removed</span>
                                            @endif
                                        </td>
                                        <td><span class="community-state-pill">{{ Str::headline($report->reason) }}</span></td>
                                        <td>{{ Str::limit($report->explanation ?: 'No additional details', 100) }}</td>
                                        <td>{{ $report->created_at->format('M j, Y g:i A') }}</td>
                                        <td>
                                            @if ($report->status === 'open')
                                                <div class="admin-action-row">
                                                    <form method="POST" action="{{ route('admin.community.reports.update', $report) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="resolved">
                                                        <button class="admin-action-button admin-action-button-primary" type="submit">Resolve</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.community.reports.update', $report) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="dismissed">
                                                        <button class="admin-action-button admin-action-button-secondary" type="submit">Dismiss</button>
                                                    </form>
                                                </div>
                                            @else
                                                <small>{{ Str::headline($report->status) }} by {{ $report->resolved_by }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="admin-empty-state">No reports in this queue.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($reports->hasPages())<div class="community-pagination mt-6">{{ $reports->links() }}</div>@endif
                </section>

                <section class="admin-panel mt-6">
                    <div class="admin-panel-head">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-primary">Discussion Control</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-foreground">Search and moderate threads</h2>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.community.index') }}" class="community-admin-filters">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title, content, or author">
                        <select name="category">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <select name="thread_status">
                            <option value="">Any status</option>
                            <option value="open" @selected(request('thread_status') === 'open')>Open</option>
                            <option value="locked" @selected(request('thread_status') === 'locked')>Locked</option>
                            <option value="solved" @selected(request('thread_status') === 'solved')>Solved</option>
                            <option value="hidden" @selected(request('thread_status') === 'hidden')>Hidden</option>
                        </select>
                        <button type="submit" class="admin-action-button admin-action-button-primary">Filter</button>
                    </form>

                    <div class="admin-table-wrap mt-5">
                        <table class="admin-table">
                            <thead><tr><th>Discussion</th><th>Category</th><th>Author</th><th>Replies</th><th>Status</th><th>Moderate</th></tr></thead>
                            <tbody>
                                @forelse ($threads as $thread)
                                    <tr>
                                        <td>
                                            @if ($thread->trashed())
                                                <strong>{{ $thread->title }}</strong><small class="admin-table-sub">Hidden {{ $thread->deleted_at->diffForHumans() }}</small>
                                            @else
                                                <a href="{{ route('community.threads.show', $thread) }}" class="community-admin-link" target="_blank">{{ $thread->title }}</a>
                                                <small class="admin-table-sub">{{ optional($thread->last_activity_at)->diffForHumans() }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.community.threads.moderate', $thread->id) }}" class="community-inline-move">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="action" value="move">
                                                <select name="category_id" onchange="this.form.submit()" @disabled($thread->trashed())>
                                                    @foreach ($categories as $category)
                                                        <option value="{{ $category->id }}" @selected($thread->category_id === $category->id)>{{ $category->name }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td>{{ $thread->authorLabel() }} @if($thread->is_admin)<span class="community-mentor-badge">Mentor</span>@endif</td>
                                        <td>{{ $thread->replies_count }}</td>
                                        <td>
                                            <div class="community-admin-states">
                                                @if($thread->is_pinned)<span class="community-state-pill is-pinned">Pinned</span>@endif
                                                @if($thread->is_locked)<span class="community-state-pill">Locked</span>@endif
                                                @if($thread->accepted_reply_id)<span class="community-state-pill is-solved">Solved</span>@endif
                                                @if($thread->trashed())<span class="community-state-pill is-danger">Hidden</span>@endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="admin-action-row community-admin-actions">
                                                @if ($thread->trashed())
                                                    <form method="POST" action="{{ route('admin.community.threads.restore', $thread->id) }}">
                                                        @csrf
                                                        <button class="admin-action-button admin-action-button-primary" type="submit">Restore</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.community.threads.moderate', $thread->id) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="action" value="toggle_pin">
                                                        <button class="admin-action-button admin-action-button-secondary" type="submit">{{ $thread->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.community.threads.moderate', $thread->id) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="action" value="toggle_lock">
                                                        <button class="admin-action-button admin-action-button-secondary" type="submit">{{ $thread->is_locked ? 'Unlock' : 'Lock' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.community.threads.destroy', $thread->id) }}" data-confirm="Hide this discussion from students?">
                                                        @csrf @method('DELETE')
                                                        <button class="admin-action-button admin-action-button-danger" type="submit">Hide</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="admin-empty-state">No discussions match these filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($threads->hasPages())<div class="community-pagination mt-6">{{ $threads->links() }}</div>@endif
                </section>

                <section class="admin-panel mt-6">
                    <div class="admin-panel-head">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-primary">Community Structure</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-foreground">Categories</h2>
                            <p class="mt-3 max-w-3xl text-sm leading-7 text-muted-foreground">Rename, reorder, close, or reserve categories for mentor announcements.</p>
                        </div>
                    </div>

                    <div class="community-category-admin-grid">
                        @foreach ($categories as $category)
                            <form method="POST" action="{{ route('admin.community.categories.update', $category) }}" class="community-category-admin-card">
                                @csrf @method('PUT')
                                <div class="community-category-admin-head"><strong>{{ $category->name }}</strong><span>{{ $category->threads_count }} threads</span></div>
                                <label><span>Name</span><input type="text" name="name" value="{{ $category->name }}" maxlength="80" required></label>
                                <label><span>Description</span><textarea name="description" rows="3" maxlength="500" required>{{ $category->description }}</textarea></label>
                                <label><span>Display order</span><input type="number" name="display_order" value="{{ $category->display_order }}" min="0" max="999" required></label>
                                <div class="community-category-checks">
                                    <label><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Active</label>
                                    <label><input type="checkbox" name="admin_only_posting" value="1" @checked($category->admin_only_posting)> Mentor posts only</label>
                                </div>
                                <button class="admin-action-button admin-action-button-primary" type="submit">Save category</button>
                            </form>
                        @endforeach

                        <form method="POST" action="{{ route('admin.community.categories.store') }}" class="community-category-admin-card is-new">
                            @csrf
                            <div class="community-category-admin-head"><strong>Add category</strong><span>New</span></div>
                            <label><span>Name</span><input type="text" name="name" maxlength="80" required></label>
                            <label><span>Description</span><textarea name="description" rows="3" maxlength="500" required></textarea></label>
                            <label><span>Display order</span><input type="number" name="display_order" value="{{ $categories->max('display_order') + 1 }}" min="0" max="999" required></label>
                            <div class="community-category-checks">
                                <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
                                <label><input type="checkbox" name="admin_only_posting" value="1"> Mentor posts only</label>
                            </div>
                            <button class="admin-action-button admin-action-button-primary" type="submit">Create category</button>
                        </form>
                    </div>
                </section>
            </section>
        </main>
    </body>
</html>
