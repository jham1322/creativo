<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MarketingAttribution
{
    public static function fromRequest(Request $request): array
    {
        $referrer = Str::limit((string) $request->headers->get('referer', ''), 1000, '');
        $externalReferrer = self::externalReferrer($request, $referrer);
        $clickId = self::firstValue($request, ['fbclid', 'gclid', 'ttclid', 'msclkid']);
        $source = self::clean($request->query('utm_source'));
        $medium = self::clean($request->query('utm_medium'));

        if ($source === null) {
            $source = match (true) {
                $request->filled('fbclid') => 'facebook',
                $request->filled('gclid') => 'google',
                $request->filled('ttclid') => 'tiktok',
                $request->filled('msclkid') => 'bing',
                $externalReferrer !== null => self::sourceFromHost((string) parse_url($externalReferrer, PHP_URL_HOST)),
                default => 'direct',
            };
        }

        if ($medium === null) {
            $medium = match (true) {
                $request->filled('fbclid'), $request->filled('ttclid') => 'paid_social',
                $request->filled('gclid'), $request->filled('msclkid') => 'paid_search',
                $externalReferrer !== null => 'referral',
                default => 'direct',
            };
        }

        $trackingQuery = collect(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ttclid', 'msclkid'])
            ->mapWithKeys(fn (string $key): array => $request->filled($key) ? [$key => $request->query($key)] : [])
            ->all();
        $landingUrl = $request->getPathInfo();

        if ($trackingQuery !== []) {
            $landingUrl .= '?' . http_build_query($trackingQuery);
        }

        return [
            'source' => Str::limit(strtolower($source), 120, ''),
            'medium' => Str::limit(strtolower($medium), 120, ''),
            'campaign' => self::clean($request->query('utm_campaign')),
            'content' => self::clean($request->query('utm_content')),
            'term' => self::clean($request->query('utm_term')),
            'click_id' => $clickId,
            'referrer' => $externalReferrer,
            'landing_url' => Str::limit($landingUrl, 1500, ''),
            'meaningful' => $trackingQuery !== [] || $externalReferrer !== null,
        ];
    }

    private static function firstValue(Request $request, array $keys): ?string
    {
        foreach ($keys as $key) {
            if ($request->filled($key)) {
                return self::clean($request->query($key), 500);
            }
        }

        return null;
    }

    private static function clean(mixed $value, int $limit = 255): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $limit, '');
    }

    private static function externalReferrer(Request $request, string $referrer): ?string
    {
        if ($referrer === '') {
            return null;
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));

        if ($host === '' || $host === strtolower($request->getHost())) {
            return null;
        }

        return $referrer;
    }

    private static function sourceFromHost(string $host): string
    {
        $host = strtolower(preg_replace('/^www\./', '', $host) ?? $host);

        return match (true) {
            str_contains($host, 'facebook.com'), str_contains($host, 'messenger.com') => 'facebook',
            str_contains($host, 'instagram.com') => 'instagram',
            str_contains($host, 'google.') => 'google',
            str_contains($host, 'youtube.com'), str_contains($host, 'youtu.be') => 'youtube',
            str_contains($host, 'tiktok.com') => 'tiktok',
            str_contains($host, 'mail.') => 'email',
            default => $host !== '' ? $host : 'referral',
        };
    }
}
