<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Detects the preferred locale from the request and stores it so downstream
 * code (translators, formatters) can read it via getenv('APP_LOCALE').
 *
 * Resolution order:
 *   1. ?lang= query parameter   (e.g. /page?lang=vi)
 *   2. X-Locale request header
 *   3. Accept-Language header   (first language tag only)
 *   4. APP_LOCALE env var
 *   5. Hard-coded fallback 'en'
 *
 * Only locales present in APP_SUPPORTED_LOCALES (comma-separated env var) are
 * accepted; unknown values are silently ignored and resolution continues.
 */
class LocaleMiddleware
{
    private const FALLBACK = 'en';

    public function __invoke(Request $request, callable $next): Response
    {
        $locale = $this->resolve($request);

        // Expose for the remainder of the request lifecycle
        putenv("APP_LOCALE={$locale}");
        $_ENV['APP_LOCALE'] = $locale;

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $supported = $this->supportedLocales();

        // 1. ?lang= query param
        $lang = $request->query('lang', '');
        if ($lang !== '' && $this->isSupported($lang, $supported)) {
            return $this->sanitize($lang);
        }

        // 2. X-Locale header
        $headerLocale = $request->header('X-Locale', '');
        if ($headerLocale !== '' && $this->isSupported($headerLocale, $supported)) {
            return $this->sanitize($headerLocale);
        }

        // 3. Accept-Language header (first tag)
        $acceptLanguage = $request->header('Accept-Language', '');
        if ($acceptLanguage !== '') {
            $parsed = $this->parseAcceptLanguage($acceptLanguage);
            foreach ($parsed as $tag) {
                if ($this->isSupported($tag, $supported)) {
                    return $this->sanitize($tag);
                }
            }
        }

        // 4. APP_LOCALE env var
        $envLocale = getenv('APP_LOCALE') ?: '';
        if ($envLocale !== '' && $this->isSupported($envLocale, $supported)) {
            return $this->sanitize($envLocale);
        }

        return self::FALLBACK;
    }

    /**
     * Parse Accept-Language header into a list of locale tags, highest
     * quality-factor first. Returns the raw tags without q-values.
     *
     * e.g. "en-US,en;q=0.9,vi;q=0.8" → ['en-US', 'en', 'vi']
     */
    private function parseAcceptLanguage(string $header): array
    {
        $parts = array_map('trim', explode(',', $header));
        $tags  = [];

        foreach ($parts as $part) {
            [$tag] = explode(';', $part, 2);
            $tag   = trim($tag);
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    /** @return string[] */
    private function supportedLocales(): array
    {
        $env = getenv('APP_SUPPORTED_LOCALES') ?: '';
        if ($env === '') {
            return []; // empty = accept everything
        }

        return array_map('trim', explode(',', $env));
    }

    private function isSupported(string $locale, array $supported): bool
    {
        if ($supported === []) {
            return true; // no restriction configured
        }

        $sanitized = $this->sanitize($locale);

        // Exact match
        if (in_array($sanitized, $supported, true)) {
            return true;
        }

        // Language-only match: "en-US" satisfies "en" support entry
        $lang = explode('-', $sanitized)[0];
        return in_array($lang, $supported, true);
    }

    private function sanitize(string $locale): string
    {
        // Keep only alphanumeric, hyphens, and underscores
        return preg_replace('/[^a-zA-Z0-9_-]/', '', $locale);
    }
}
