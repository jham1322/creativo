<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.meta-head', [
            'title' => trim($__env->yieldContent('title', 'Student Community')) . ' | CreativeQuad',
            'description' => 'Private student community for CreativeQuad vibe coding students.',
            'robots' => 'noindex,nofollow',
            'canonical' => url()->current(),
        ])
        <style>html,body{background:#020f18;color:#f4f8ff}</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,700|inter:400,500,600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('build/assets/app-community-fix-20260815071339.css') }}?v=202608160115">
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        @include('partials.meta-pixel-noscript')
        <main class="community-page">
            <div class="pointer-events-none absolute inset-0 page-aura" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 hero-grid opacity-[0.025]" aria-hidden="true"></div>

            <div class="community-shell">
                <aside class="community-sidebar">
                    <div>
                        <a href="{{ route('community.index') }}" class="lms-brand">
                            <img src="{{ asset('images/branding/logo.webp') }}" alt="Creative Quad" class="lms-brand-mark">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Student Community</p>
                                <p class="mt-1 text-sm text-muted-foreground">Building together</p>
                            </div>
                        </a>

                        <nav class="community-nav" aria-label="Community categories">
                            <a href="{{ route('community.index') }}" class="community-nav-link {{ request()->routeIs('community.index') ? 'is-active' : '' }}">
                                <span class="community-nav-icon">⌂</span>
                                <span>All discussions</span>
                            </a>
                            @foreach ($communityCategories as $navCategory)
                                <a
                                    href="{{ route('community.categories.show', $navCategory) }}"
                                    class="community-nav-link {{ isset($selectedCategory) && $selectedCategory?->is($navCategory) ? 'is-active' : '' }}"
                                >
                                    <span class="community-nav-dot"></span>
                                    <span>{{ $navCategory->name }}</span>
                                    <small>{{ $navCategory->threads_count }}</small>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <div class="community-sidebar-footer">
                        <div class="community-profile-chip">
                            <span class="community-avatar">{{ mb_strtoupper(mb_substr($communityActorName, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $communityActorName }}</strong>
                                <small>{{ $communityIsAdmin ? 'Mentor access' : 'Paid student' }}</small>
                            </div>
                        </div>
                        <a href="{{ $communityIsAdmin ? route('admin.dashboard') : route('lms.dashboard') }}" class="community-back-link">
                            ← Back to {{ $communityIsAdmin ? 'admin' : 'course' }} dashboard
                        </a>
                    </div>
                </aside>

                <section class="community-main">
                    <header class="community-mobile-header">
                        <a href="{{ route('community.index') }}" class="community-mobile-brand">CreativeQuad <span>Community</span></a>
                        <a href="{{ route('community.threads.create') }}" class="community-mobile-create">+ Post</a>
                    </header>

                    @if (session('community_status'))
                        <div class="community-flash" role="status">
                            <span>✓</span>
                            {{ session('community_status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="community-errors" role="alert">
                            <strong>Please check the following:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </section>
            </div>
        </main>
    </body>
</html>
