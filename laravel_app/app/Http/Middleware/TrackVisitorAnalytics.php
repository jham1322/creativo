<?php

namespace App\Http\Middleware;

use App\Models\AnalyticsPageView;
use App\Models\AnalyticsVisitor;
use App\Support\MarketingAttribution;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackVisitorAnalytics
{
    private const PAGE_VIEW_DEDUPE_SECONDS = 120;

    private const VISITOR_TOUCH_DEDUPE_SECONDS = 300;

    private static ?bool $analyticsTablesReady = null;

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        if (! $this->analyticsTablesReady()) {
            return $response;
        }

        $visitorKey = (string) ($request->cookie(AnalyticsVisitor::COOKIE_NAME) ?: Str::uuid());

        if (! $request->cookies->has(AnalyticsVisitor::COOKIE_NAME)) {
            Cookie::queue(
                cookie(
                    name: AnalyticsVisitor::COOKIE_NAME,
                    value: $visitorKey,
                    minutes: 60 * 24 * 365,
                    path: '/',
                    secure: $request->isSecure(),
                    httpOnly: true,
                    sameSite: 'lax',
                )
            );
        }

        try {
            $this->recordVisit($request, $visitorKey);
        } catch (Throwable) {
            // Analytics should never make the public website unavailable.
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson()) {
            return false;
        }

        if ($request->user() !== null) {
            return false;
        }

        if ($request->routeIs('admin.*') || $request->routeIs('webhooks.*')) {
            return false;
        }

        if ($request->is('up')) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');

        return $contentType === '' || str_contains($contentType, 'text/html');
    }

    private function analyticsTablesReady(): bool
    {
        if (self::$analyticsTablesReady !== null) {
            return self::$analyticsTablesReady;
        }

        self::$analyticsTablesReady = Schema::hasTable('analytics_visitors')
            && Schema::hasTable('analytics_page_views');

        return self::$analyticsTablesReady;
    }

    private function recordVisit(Request $request, string $visitorKey): void
    {
        $now = now();
        $path = '/' . ltrim($request->path(), '/');
        $path = $path === '//' ? '/' : $path;
        $routeName = (string) ($request->route()?->getName() ?? '');
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $user = $request->user();
        $ipHash = hash('sha256', (string) ($request->ip() ?? 'unknown'));
        $userAgent = Str::limit((string) $request->userAgent(), 1000, '');
        $referrer = Str::limit((string) $request->headers->get('referer', ''), 1000, '');
        $cache = Cache::store('file');
        $visitorTouchKey = sprintf('analytics:visitor:%s:touch:%s', $visitorKey, sha1($path));
        $pageViewKey = sprintf('analytics:view:%s:%s', $visitorKey, sha1($path));
        $shouldTouchVisitor = $cache->add($visitorTouchKey, true, now()->addSeconds(self::VISITOR_TOUCH_DEDUPE_SECONDS));
        $shouldCountPageView = $cache->add($pageViewKey, true, now()->addSeconds(self::PAGE_VIEW_DEDUPE_SECONDS));

        if (! $shouldTouchVisitor && ! $shouldCountPageView) {
            return;
        }

        $visitor = AnalyticsVisitor::query()->firstOrNew([
            'visitor_key' => $visitorKey,
        ]);

        if (! $visitor->exists) {
            $visitor->first_seen_at = $now;
            $visitor->landing_path = $path;
            $visitor->landing_route_name = $routeName !== '' ? $routeName : null;
            $visitor->page_views = 0;
        }

        $touch = MarketingAttribution::fromRequest($request);

        if (! $visitor->exists || $visitor->first_source === null) {
            $this->applyTouch($visitor, 'first', $touch);
        }

        if (! $visitor->exists || $touch['meaningful'] || $visitor->last_source === null) {
            $this->applyTouch($visitor, 'last', $touch);
        }

        $visitor->session_id = $sessionId;
        $visitor->user_id = $user?->id;
        $visitor->last_seen_at = $now;
        $visitor->last_path = $path;
        $visitor->last_route_name = $routeName !== '' ? $routeName : null;
        $visitor->ip_hash = $ipHash;
        $visitor->user_agent = $userAgent !== '' ? $userAgent : null;
        $visitor->referrer = $referrer !== '' ? $referrer : null;

        if ($shouldCountPageView) {
            $visitor->page_views = (int) $visitor->page_views + 1;
        }

        $visitor->save();

        if (! $shouldCountPageView) {
            return;
        }

        AnalyticsPageView::query()->create([
            'visitor_key' => $visitorKey,
            'session_id' => $sessionId,
            'user_id' => $user?->id,
            'path' => $path,
            'route_name' => $routeName !== '' ? $routeName : null,
            'referrer' => $referrer !== '' ? $referrer : null,
            'ip_hash' => $ipHash,
            'user_agent' => $userAgent !== '' ? $userAgent : null,
            'viewed_at' => $now,
        ]);
    }

    private function applyTouch(AnalyticsVisitor $visitor, string $prefix, array $touch): void
    {
        foreach (['source', 'medium', 'campaign', 'content', 'term', 'click_id', 'referrer', 'landing_url'] as $field) {
            $visitor->setAttribute("{$prefix}_{$field}", $touch[$field] ?? null);
        }
    }
}
