<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.meta-head', [
            'title' => 'LMS Dashboard | Creative Quad Vibe Coding Course',
            'description' => 'Student dashboard for the Creative Quad Vibe Coding Course.',
            'robots' => 'noindex,nofollow',
            'canonical' => route('lms.dashboard'),
        ])
        <style>html,body{background:#020f18;color:#f4f8ff}</style>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,700|inter:400,500,600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://assets.mediadelivery.net/playerjs/player-0.1.0.min.js" defer></script>
        <script src="{{ asset('lms-video-behavior.js') . '?v=202608150912' }}" defer></script>
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        @include('partials.meta-pixel-noscript')
        <main class="relative min-h-screen overflow-x-hidden bg-background">
            <div class="pointer-events-none absolute inset-0 page-aura" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 hero-grid opacity-[0.035]" aria-hidden="true"></div>

            <div class="lms-shell">
                <aside class="lms-sidebar">
                    <div>
                        <div class="lms-brand">
                            <img src="{{ asset('images/branding/logo.webp') }}" alt="Creative Quad" class="lms-brand-mark">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Student Area</p>
                                @isset($studentName)
                                    <p class="mt-1 text-sm text-muted-foreground">Logged in as {{ $studentName }}</p>
                                @endisset
                            </div>
                        </div>

                        <nav class="lms-sidebar-nav" aria-label="Student dashboard navigation">
                            <p class="lms-sidebar-label">Learning</p>
                            <a href="#overview" class="lms-nav-link is-active">
                                <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h4A1.5 1.5 0 0 1 11 5.5v4A1.5 1.5 0 0 1 9.5 11h-4A1.5 1.5 0 0 1 4 9.5v-4Zm9 0A1.5 1.5 0 0 1 14.5 4h4A1.5 1.5 0 0 1 20 5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4A1.5 1.5 0 0 1 13 9.5v-4Zm-9 9A1.5 1.5 0 0 1 5.5 13h4a1.5 1.5 0 0 1 1.5 1.5v4A1.5 1.5 0 0 1 9.5 20h-4A1.5 1.5 0 0 1 4 18.5v-4Zm9 0a1.5 1.5 0 0 1 1.5-1.5h4a1.5 1.5 0 0 1 1.5 1.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a1.5 1.5 0 0 1-1.5-1.5v-4Z" stroke="currentColor" stroke-width="1.7"/></svg></span>
                                <span>Overview</span>
                            </a>
                            <a href="#curriculum" class="lms-nav-link">
                                <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v16H6.5A2.5 2.5 0 0 0 4 21.5v-16ZM20 5.5A2.5 2.5 0 0 0 17.5 3H13v16h4.5a2.5 2.5 0 0 1 2.5 2.5v-16Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
                                <span>Curriculum</span>
                            </a>
                            <a href="#resources" class="lms-nav-link">
                                <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 3.5h8l3 3v14H7a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7"/><path d="M14 3.5v4h4M9 12h6M9 16h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                                <span>Resources</span>
                            </a>
                            <a href="{{ route('community.index') }}" class="lms-nav-link lms-community-link">
                                <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M8.5 18.5 4 21v-5.2A8 8 0 1 1 8.5 18.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M8 10h8M8 14h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                                <span>Community</span>
                                <span class="lms-nav-badge">Connect</span>
                            </a>

                            <p class="lms-sidebar-label lms-sidebar-label-secondary">Account</p>
                            <a href="{{ url('/') }}" class="lms-nav-link">
                                <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m10 6-6 6 6 6M4 12h15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                <span>Back to landing</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="lms-nav-link w-full text-left">
                                    <span class="lms-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M15 8l4 4-4 4M9 12h10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                    <span>Log out</span>
                                </button>
                            </form>
                        </nav>
                    </div>

                    <div class="lms-sidebar-footer">
                        <span class="lms-sidebar-footer-icon" aria-hidden="true">✦</span>
                        <div>
                            <p class="lms-sidebar-footer-title">Build with the community</p>
                            <p class="lms-sidebar-footer-copy">Share progress, ask questions, and learn with other students.</p>
                        </div>
                    </div>
                </aside>

                <section class="lms-main">
                    <header class="lms-topbar" id="overview">
                        <div>
                            <p class="text-sm font-medium uppercase tracking-[0.24em] text-primary">Welcome back</p>
                            <h2 class="display-title mt-3 text-balance text-3xl font-semibold tracking-tight text-foreground md:text-4xl">
                                {{ $hasPaidAccess ? 'Your course dashboard is ready' : 'Your dashboard is ready, but payment is still pending' }}
                            </h2>
                            <p class="mt-4 max-w-3xl text-base leading-8 text-muted-foreground">
                                @if ($hasPaidAccess)
                                    Start learning right away. Your videos, lesson flow, and resources are all in one place so you can move from prompts to a real web app without getting lost.
                                @else
                                    Your account is already created. To unlock the videos and course modules, complete your payment using the same checkout you started earlier.
                                @endif
                            </p>
                        </div>

                        @if (request('enrolled'))
                            <div class="lms-success-banner">
                                <span class="lms-success-dot"></span>
                                <div>
                                    <p class="font-semibold text-foreground">Enrollment successful</p>
                                    <p class="mt-1 text-sm leading-6 text-muted-foreground">
                                        Your payment was confirmed and your dashboard access is now open.
                                    </p>
                                </div>
                            </div>
                        @endif

                        @unless ($hasPaidAccess)
                            <div class="lms-pending-banner">
                                <div>
                                    <p class="font-semibold text-foreground">Payment still needed to unlock the course</p>
                                    <p class="mt-1 text-sm leading-6 text-muted-foreground">
                                        {{ session('pending_payment_notice', 'Please complete your pending payment to unlock all lessons, videos, and resources in your dashboard.') }}
                                    </p>
                                    @if ($pendingOrder?->payment_method)
                                        <p class="mt-3 text-xs font-medium uppercase tracking-[0.2em] text-primary/85">
                                            Current payment gateway: {{ $pendingOrder->payment_method }}
                                        </p>
                                    @endif
                                    @if (($pendingOrder?->payment_method ?? '') === 'OFFLINE_GCASH')
                                        <div class="checkout-payment-note checkout-payment-note-compact mt-4">
                                            <p class="checkout-payment-note-title">Offline GCash payment details</p>
                                            <p class="checkout-payment-note-body">
                                                Send your payment to <strong>{{ $offlineGcashDetails['name'] }}</strong> at
                                                <strong>{{ $offlineGcashDetails['number'] }}</strong>, then wait for admin approval.
                                            </p>
                                        </div>
                                    @endif
                                </div>

                                <div class="lms-pending-actions">
                                    @if ($pendingOrder?->invoice_url)
                                        <a href="{{ $pendingOrder->invoice_url }}" class="lms-pending-button">
                                            Continue payment
                                        </a>
                                    @endif
                                    <p class="text-sm leading-6 text-muted-foreground">
                                        Need a different gateway? Choose another payment method below and we’ll open a new checkout for you.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('lms.pending-payment.retry') }}" class="lms-pending-retry-form">
                                    @csrf
                                    <div class="lms-pending-method-list">
                                        @foreach ($paymentMethodOptions as $key => $method)
                                            <label class="checkout-method-option">
                                                <input
                                                    class="checkout-method-radio"
                                                    type="radio"
                                                    name="payment_method"
                                                    value="{{ $key }}"
                                                    @checked(old('payment_method', strtolower((string) $pendingOrder?->payment_method ?: 'qrph')) === $key)
                                                >
                                                <div class="checkout-method-panel">
                                                    <div class="checkout-method-head">
                                                        <span class="checkout-method-control" aria-hidden="true"></span>
                                                        <div class="checkout-method-title-wrap">
                                                            <span class="checkout-method-title">{{ $method['title'] }}</span>
                                                            <span class="checkout-method-logo {{ $method['logoClass'] }}">{{ $method['logo'] }}</span>
                                                            @if (! empty($method['recommended']))
                                                                <span class="checkout-method-recommend-badge">Recommended</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="checkout-method-body">
                                                        {{ $method['description'] }}
                                                    </div>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    @error('payment_method')
                                        <small class="checkout-field-error">{{ $message }}</small>
                                    @enderror

                                    <button type="submit" class="lms-pending-secondary-button">
                                        Change gateway and pay again
                                    </button>
                                </form>
                            </div>
                        @endunless
                    </header>

                    <section class="lms-section" id="curriculum">
                        <div class="lms-curriculum-heading">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Curriculum</p>
                                <h3 class="mt-2 text-3xl font-semibold tracking-tight text-foreground">Watch the course videos</h3>
                                <p class="lms-curriculum-intro">A guided path from your first Codex setup to launching a complete Laravel application online.</p>
                            </div>
                            <div class="lms-curriculum-pill">
                                {{ $hasPaidAccess ? 'Follow the lessons in order and open each module as you progress.' : 'The lesson list is visible, but full access unlocks only after successful payment.' }}
                            </div>
                        </div>

                        <div class="lms-curriculum-overview" aria-label="Course curriculum overview">
                            <div class="lms-curriculum-stat">
                                <span class="lms-curriculum-stat-icon" aria-hidden="true">▶</span>
                                <div><strong>{{ count($lessons) }}</strong><small>Guided modules</small></div>
                            </div>
                            <div class="lms-curriculum-stat">
                                <span class="lms-curriculum-stat-icon" aria-hidden="true">✦</span>
                                <div><strong>Project-based</strong><small>Build while you learn</small></div>
                            </div>
                            <div class="lms-curriculum-stat">
                                <span class="lms-curriculum-stat-icon" aria-hidden="true">↗</span>
                                <div><strong>Launch ready</strong><small>From idea to deployment</small></div>
                            </div>
                        </div>

                        <div class="mt-8 grid gap-4 @unless($hasPaidAccess) lms-is-locked @endunless" id="lms-curriculum-list">
                            @foreach ($lessons as $lesson)
                                @php
                                    $hasTimedLaravelPrompt = $lesson->title === 'Laravel Framework Installation';
                                    $lessonResource = match ($lesson->title) {
                                        'How to Create a Front-End Wireframe Design Using AI' => [
                                            'eyebrow' => 'Design resource',
                                            'title' => 'Create your wireframe with Google Stitch',
                                            'copy' => 'Open Google Stitch and use AI to turn your interface idea into a practical front-end wireframe before you start coding.',
                                            'cta' => 'Open Google Stitch',
                                            'url' => 'https://stitch.withgoogle.com/projects/6321885894347484253',
                                            'affiliate' => false,
                                        ],
                                        'Creating the Website Structure (Part 1)' => [
                                            'eyebrow' => 'Project reference',
                                            'title' => 'Follow the course wireframe in Google Stitch',
                                            'copy' => 'Keep this shared Stitch project open while building the page structure so your sections, hierarchy, and layout stay aligned with the course.',
                                            'cta' => 'View Stitch project',
                                            'url' => 'https://stitch.withgoogle.com/projects/6321885894347484253',
                                            'affiliate' => false,
                                        ],
                                        'Deploying Your Laravel App to DreamHost' => [
                                            'eyebrow' => 'Recommended hosting',
                                            'title' => 'Get DreamHost for your Laravel deployment',
                                            'copy' => 'Use this recommended DreamHost offer when you are ready to put your Laravel project online and follow the deployment lesson.',
                                            'cta' => 'Claim the DreamHost offer',
                                            'url' => 'https://click.dreamhost.com/aff_c?offer_id=8&aff_id=18335&url_id=145',
                                            'affiliate' => true,
                                        ],
                                        default => null,
                                    };
                                @endphp
                                <article
                                    class="lms-lesson-row {{ $loop->first ? 'is-current' : '' }} {{ $lessonResource ? 'has-resource' : '' }} {{ $lessonResource && $lessonResource['affiliate'] ? 'has-featured-resource' : '' }}"
                                    data-lesson data-lesson-id="{{ $lesson->id }}"
                                >
                                    <button type="button" class="lms-lesson-trigger" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" @disabled(! $hasPaidAccess)>
                                        <div class="lms-lesson-index"><small>Lesson</small><span>{{ $lesson->lesson_number }}</span></div>
                                        <div class="lms-lesson-content">
                                            <div class="lms-lesson-kicker">
                                                <span>Module {{ $lesson->lesson_number }}</span>
                                                @if ($lessonResource)
                                                    <span class="lms-resource-included">Resource included</span>
                                                @endif
                                            </div>
                                            <h4 class="text-xl font-semibold text-foreground">{{ $lesson->title }}</h4>
                                            <p class="mt-2 text-sm leading-7 text-muted-foreground">
                                                {{ $lesson->description }}
                                            </p>
                                            @if (str_contains($lesson->title, 'Common Student Mistakes'))
                                                <div class="lms-important-lesson-badge">
                                                    <span>Important, don’t skip</span>
                                                    <small>Skipping this can cause lots of errors later.</small>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="lms-lesson-meta">
                                            <span class="{{ $lesson->status_badge_class }}">{{ $lesson->status_label }}</span>
                                            <span class="lms-lesson-time">{{ $lesson->duration }}</span>
                                            <span class="lms-lesson-chevron">⌄</span>
                                        </div>
                                    </button>
                                    <div class="lms-lesson-panel {{ $loop->first ? 'is-open' : '' }}">
                                        @if ($lessonResource)
                                            <aside class="lms-lesson-resource {{ $lessonResource['affiliate'] ? 'is-affiliate' : '' }}">
                                                <span class="lms-lesson-resource-icon" aria-hidden="true">
                                                    @if ($lessonResource['affiliate'])
                                                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5h16v10A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-10Z" stroke="currentColor" stroke-width="1.7"/><path d="M7 8.5V7a5 5 0 0 1 10 0v1.5M8 14h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24" fill="none"><path d="M10 14a3.5 3.5 0 0 0 5 0l3-3a3.5 3.5 0 0 0-5-5l-1.3 1.3M14 10a3.5 3.5 0 0 0-5 0l-3 3a3.5 3.5 0 0 0 5 5l1.3-1.3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                                    @endif
                                                </span>
                                                <div class="lms-lesson-resource-copy">
                                                    <p class="lms-lesson-resource-eyebrow">{{ $lessonResource['eyebrow'] }}</p>
                                                    <h5>{{ $lessonResource['title'] }}</h5>
                                                    <p>{{ $lessonResource['copy'] }}</p>
                                                    @if ($lessonResource['affiliate'])
                                                        <small class="lms-affiliate-disclosure">Affiliate resource · Your purchase may support Creative Quad at no extra cost to you.</small>
                                                    @endif
                                                </div>
                                                <a
                                                    href="{{ $lessonResource['url'] }}"
                                                    target="_blank"
                                                    rel="{{ $lessonResource['affiliate'] ? 'sponsored noopener noreferrer' : 'noopener noreferrer' }}"
                                                    class="lms-lesson-resource-cta"
                                                >
                                                    <span>{{ $lessonResource['cta'] }}</span>
                                                    <span aria-hidden="true">↗</span>
                                                </a>
                                            </aside>
                                        @endif

                                        @if ($lesson->embed_video_url)
                                            @if (str_contains($lesson->embed_video_url, 'youtube'))
                                                <div
                                                    class="video-wrapper video-wrapper-locked"
                                                    data-video-shell
                                                    @if ($hasTimedLaravelPrompt)
                                                        data-prompt-time="169"
                                                        data-prompt-url="{{ route('lms.resources.laravel-setup-prompt') }}"
                                                        data-access-cue-time="276"
                                                    @endif
                                                >
                                                    <div class="video-placeholder" data-video-placeholder>
                                                        <button
                                                            type="button"
                                                            class="video-play-trigger"
                                                            data-video-play
                                                            data-embed-src="{{ $lesson->embed_video_url }}"
                                                            data-video-title="{{ $lesson->title }}"
                                                        >
                                                            <span class="video-play-icon" aria-hidden="true">▶</span>
                                                            <span>Play lesson video</span>
                                                        </button>
                                                    </div>
                                                    <iframe
                                                        title="{{ $lesson->title }}"
                                                        loading="lazy"
                                                        referrerpolicy="strict-origin-when-cross-origin"
                                                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                                                        allowfullscreen
                                                        data-video-frame
                                                    ></iframe>
                                                    @if ($hasTimedLaravelPrompt)
                                                        <aside
                                                            class="lms-video-access-cue"
                                                            data-access-cue
                                                            role="status"
                                                            aria-live="polite"
                                                            hidden
                                                        >
                                                            <span class="lms-video-access-cue-icon" aria-hidden="true">
                                                                <svg viewBox="0 0 24 24" fill="none">
                                                                    <path d="M12 3 5.5 6v5.2c0 4.4 2.7 8.4 6.5 9.8 3.8-1.4 6.5-5.4 6.5-9.8V6L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                                                    <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </span>
                                                            <span class="lms-video-access-cue-copy">
                                                                <strong>Important: choose Full access</strong>
                                                                <small>Select “Full access” before continuing so Codex can work with your complete project.</small>
                                                            </span>
                                                            <button type="button" data-access-cue-close aria-label="Dismiss Full access reminder">×</button>
                                                        </aside>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="video-wrapper">
                                                    <iframe
                                                        src="{{ $lesson->embed_video_url }}"
                                                        title="{{ $lesson->title }}"
                                                        loading="lazy"
                                                        referrerpolicy="strict-origin-when-cross-origin"
                                                        allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
                                                        allowfullscreen
                                                        webkitallowfullscreen
                                                        mozallowfullscreen
                                                    ></iframe>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>

                    <section class="lms-hosting-offer reveal reveal-delay-2" id="hosting-offer">
                        <div class="lms-hosting-orb lms-hosting-orb-a" aria-hidden="true"></div>
                        <div class="lms-hosting-orb lms-hosting-orb-b" aria-hidden="true"></div>
                        <div class="lms-hosting-grid">
                            <div class="lms-hosting-copy">
                                <div class="lms-hosting-badges" aria-label="Hosting offer badges">
                                    <span class="lms-hosting-badge">Student Exclusive</span>
                                    <span class="lms-hosting-badge lms-hosting-badge-off">75% OFF</span>
                                    <span class="lms-hosting-badge">FREE Domain</span>
                                    <span class="lms-hosting-badge">Recommended</span>
                                </div>

                                <p class="lms-hosting-kicker">Launch your projects online with DreamHost</p>
                                <h3 class="lms-hosting-title lms-hosting-title-promo">
                                    Exclusive Student Hosting Offer
                                </h3>
                                <p class="lms-hosting-body">
                                    After building your Laravel apps and portfolio projects inside the course, you’ll need hosting to deploy them online. DreamHost is beginner-friendly and perfect for launching real-world projects.
                                </p>

                                <div class="lms-hosting-price-row">
                                    <div class="lms-hosting-price-card">
                                        <span class="lms-hosting-price-label">Limited student pricing</span>
                                        <strong>Only around ₱2,000/year</strong>
                                    </div>
                                    <div class="lms-hosting-price-card">
                                        <span class="lms-hosting-price-label">Built for this course</span>
                                        <strong>Recommended for Vibe Coding Students</strong>
                                        <small class="lms-hosting-price-note">Build and host as much as 30 web applications on one plan.</small>
                                    </div>
                                </div>

                                <ul class="lms-hosting-features">
                                    <li>Deploy Laravel projects</li>
                                    <li>Host portfolio websites</li>
                                    <li>Launch AI web apps</li>
                                    <li>WordPress ready</li>
                                    <li>Beginner friendly</li>
                                    <li>Fast setup</li>
                                </ul>

                                <div class="lms-hosting-actions">
                                    <a
                                        href="https://click.dreamhost.com/aff_c?offer_id=8&aff_id=18335&url_id=145"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="lms-hosting-cta"
                                    >
                                        <span>Claim Student Discount</span>
                                        <span class="lms-hosting-cta-icon" aria-hidden="true">→</span>
                                    </a>
                                    <p class="lms-hosting-note">FREE Domain Included</p>
                                </div>
                            </div>

                            <div class="lms-hosting-visual" aria-hidden="true">
                                <div class="lms-hosting-particles">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>
                                <div class="lms-hosting-cloud">
                                    <span class="lms-hosting-cloud-dot"></span>
                                    <span class="lms-hosting-cloud-text">DreamHost cloud</span>
                                </div>
                                <div class="lms-hosting-server-stack">
                                    <div class="lms-hosting-server">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                    <div class="lms-hosting-server">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                    <div class="lms-hosting-server">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                </div>
                                <div class="lms-hosting-signal lms-hosting-signal-a"></div>
                                <div class="lms-hosting-signal lms-hosting-signal-b"></div>
                                <div class="lms-hosting-terminal">
                                    <div class="lms-hosting-terminal-bar">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                    <div class="lms-hosting-terminal-line"></div>
                                    <div class="lms-hosting-terminal-line short"></div>
                                    <div class="lms-hosting-terminal-line"></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="lms-section lms-resource-grid @unless($hasPaidAccess) lms-is-locked @endunless" id="resources">
                        <article class="lms-resource-card lms-project-card">
                            <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Project File</p>
                            <h4 class="mt-3 text-2xl font-semibold tracking-tight text-foreground">Featured Stitch project reference</h4>
                            <p class="mt-5 text-sm leading-7 text-muted-foreground">
                                Open the shared Stitch project reference for this course and use it as a visual guide while building your own version inside the LMS flow.
                            </p>
                            <a
                                href="https://stitch.withgoogle.com/projects/6321885894347484253"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="lms-project-link"
                            >
                                Open Stitch project →
                            </a>
                        </article>

                        <article class="lms-resource-card lms-project-card">
                            <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Prompt File</p>
                            <h4 class="mt-3 text-2xl font-semibold tracking-tight text-foreground">Laravel shared hosting setup prompt</h4>
                            <p class="mt-5 text-sm leading-7 text-muted-foreground">
                                Open this copy-ready prompt when you need Codex or ChatGPT to scaffold a fresh Laravel app that works well on shared hosting like DreamHost.
                            </p>
                            <a
                                href="{{ route('lms.resources.laravel-setup-prompt') }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="lms-project-link"
                            >
                                Open Laravel setup prompt →
                            </a>
                        </article>

                        <article class="lms-resource-card">
                            <p class="text-xs font-medium uppercase tracking-[0.22em] text-primary">Support</p>
                            <h4 class="mt-3 text-2xl font-semibold tracking-tight text-foreground">Stay unstuck faster</h4>
                            <p class="mt-5 text-sm leading-7 text-muted-foreground">
                                Keep your questions organized, revisit the lesson sequence, and continue building without losing momentum.
                            </p>
                            <a href="{{ url('/') }}#instructor" class="mt-6 inline-flex text-sm font-semibold text-primary transition hover:text-accent">
                                Return to the course page →
                            </a>
                        </article>
                    </section>
                </section>
            </div>
        </main>

        <div class="lms-prompt-modal" data-lms-prompt-modal hidden>
            <button type="button" class="lms-prompt-backdrop" data-prompt-close aria-label="Close prompt"></button>
            <section
                class="lms-prompt-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="lms-prompt-title"
                aria-describedby="lms-prompt-description"
            >
                <div class="lms-prompt-dialog-glow" aria-hidden="true"></div>
                <header class="lms-prompt-header">
                    <div>
                        <p class="lms-prompt-kicker">Prompt ready at 2:49</p>
                        <h2 id="lms-prompt-title">Copy your Laravel setup prompt</h2>
                        <p id="lms-prompt-description">
                            The lesson is paused so you can copy this into Codex or ChatGPT, then continue watching.
                        </p>
                    </div>
                    <button type="button" class="lms-prompt-close" data-prompt-close aria-label="Close and continue lesson">×</button>
                </header>

                <div class="lms-prompt-copy-shell">
                    <textarea
                        class="lms-prompt-content"
                        data-prompt-content
                        aria-label="Laravel shared hosting setup prompt"
                        readonly
                    >Loading your prompt...</textarea>
                </div>
                <p class="lms-prompt-status" data-prompt-status aria-live="polite"></p>

                <footer class="lms-prompt-actions">
                    <a
                        href="{{ route('lms.resources.laravel-setup-prompt') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="lms-prompt-resource-link"
                    >
                        Open full prompt
                    </a>
                    <div class="lms-prompt-action-buttons">
                        <button type="button" class="lms-prompt-continue" data-prompt-close>Continue lesson</button>
                        <button type="button" class="lms-prompt-copy" data-prompt-copy disabled>
                            <span data-prompt-copy-label>Copy prompt</span>
                        </button>
                    </div>
                </footer>
            </section>
        </div>
    </body>
</html>
