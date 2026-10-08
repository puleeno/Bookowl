<?php

declare(strict_types=1);

/**
 * Global helper functions available throughout the application.
 */

if (!function_exists('env')) {
    /**
     * Get an environment variable, with an optional default.
     *
     * Reads from the real environment (getenv) with $_ENV / $_SERVER as
     * fallbacks. Returns $default when the variable is not set or is empty.
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        // Cast well-known string literals to their typed equivalents
        return match (strtolower((string) $value)) {
            'true',  '(true)'  => true,
            'false', '(false)' => false,
            'null',  '(null)'  => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }
}

if (!function_exists('app')) {
    /**
     * Get the application instance, or resolve a binding from the container.
     *
     * @param  string|null $abstract
     * @param  array       $parameters
     * @return mixed
     */
    function app(?string $abstract = null, array $parameters = []): mixed
    {
        $instance = \Witals\Framework\Container\Container::getInstance();

        if ($abstract === null) {
            return $instance;
        }

        return $instance?->make($abstract, $parameters);
    }
}

if (!function_exists('config')) {
    /**
     * Get a configuration value using dot notation.
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    function config(string $key, mixed $default = null): mixed
    {
        $app = \Witals\Framework\Container\Container::getInstance();

        if ($app === null) {
            return $default;
        }

        return $app->config($key, $default);
    }
}

if (!function_exists('base_path')) {
    /**
     * Get the absolute path to the application base directory.
     */
    function base_path(string $path = ''): string
    {
        $app = \Witals\Framework\Container\Container::getInstance();
        return $app?->basePath($path) ?? ($path !== '' ? (getcwd() . DIRECTORY_SEPARATOR . $path) : (string) getcwd());
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get the absolute path to the storage directory.
     */
    function storage_path(string $path = ''): string
    {
        $app = \Witals\Framework\Container\Container::getInstance();
        return $app?->storagePath($path) ?? base_path('storage' . ($path !== '' ? DIRECTORY_SEPARATOR . $path : ''));
    }
}

if (!function_exists('path_join')) {
    /**
     * Join paths safely across OS
     */
    function path_join(string ...$paths): string
    {
        return preg_replace('#/+#', '/', implode('/', array_filter($paths)));
    }
}
if (!function_exists('now')) {
    /**
     * Get a new Chronos instance for the current time
     */
    function now(): \Cake\Chronos\Chronos
    {
        return \Cake\Chronos\Chronos::now();
    }
}

if (!function_exists('trans')) {
    /**
     * Translate the given message.
     */
    function trans(string $key, array $replace = [], ?string $locale = null)
    {
        return app()->translator()->get($key, $replace, $locale);
    }
}

if (!function_exists('__')) {
    /**
     * Translate the given message (alias for trans).
     * Supports both:
     *   Witals: __($key, $replace, $locale)
     *   WordPress: __($text, $domain)
     */
    function __(string $key, array|string $replace = [], ?string $locale = null)
    {
        if (is_string($replace)) {
            // WordPress-style: __($text, $domain)
            // $replace is actually the text domain.
            // Fall back to $key (no translation in non-WP context).
            return $key;
        }
        return trans($key, $replace, $locale);
    }
}

if (!function_exists('locale_url')) {
    /**
     * Get URL with locale prefix.
     */
    function locale_url(string $path, ?string $locale = null): string
    {
        $locale = $locale ?: app()->translator()->getLocale();
        $defaultLocale = config('app.locale', 'en');
        
        $path = '/' . ltrim($path, '/');
        
        // Don't prefix if it's already prefixed
        if (preg_match('#^/([a-z]{2})(/.*)?$#', $path, $matches)) {
            $supportedLocales = config('app.locales', ['en', 'vi']);
            if (in_array($matches[1], $supportedLocales, true)) {
                return $path;
            }
        }

        if ($locale === $defaultLocale) {
            return $path;
        }
        
        return '/' . $locale . $path;
    }
}

if (!function_exists('route_url')) {
    /**
     * Get a localized URL for a route key.
     */
    function route_url(string $key, ?string $locale = null): string
    {
        $path = __('routes.' . $key, [], $locale);
        if ($path === 'routes.' . $key) {
            $path = $key; // Fallback to key if no translation
        }
        
        return locale_url($path, $locale);
    }
}

if (!function_exists('current_url_with_lang')) {
    /**
     * Get current URL with a different language code.
     */
    function current_url_with_lang(string $locale): string
    {
        $request = app(\Witals\Framework\Http\Request::class);
        $path = $request->path();
        
        // Strip out existing locale prefix from request path if present
        $supportedLocales = config('app.locales', ['en', 'vi']);
        if (preg_match('#^/([a-z]{2})(/.*)?$#', $path, $matches)) {
            if (in_array($matches[1], $supportedLocales, true)) {
                $path = ($matches[2] ?? '/');
            }
        }
        
        $url = locale_url($path, $locale);
        
        $query = $_GET;
        unset($query['lang']); // Cleanup old system
        
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }
        
        return $url;
    }
}

if (!function_exists('is_vietnam')) {
    /**
     * Check if the current locale is Vietnamese.
     */
    function is_vietnam(): bool
    {
        return app()->translator()->getLocale() === 'vi';
    }
}

if (!function_exists('current_locale')) {
    /**
     * Get the current application locale.
     */
    function current_locale(): string
    {
        return app()->translator()->getLocale();
    }
}

if (!function_exists('auth_user')) {
    /**
     * Get the currently authenticated user.
     */
    function auth_user(): ?array
    {
        $auth = app(\Witals\Framework\Contracts\Auth\AuthContextInterface::class);
        $token = $auth->getToken();
        
        return $token ? $token->getPayload() : null;
    }
}

if (!function_exists('is_authenticated')) {
    /**
     * Check if the current user is authenticated.
     */
    function is_authenticated(): bool
    {
        return auth_user() !== null;
    }
}

if (!function_exists('view')) {
    /**
     * Render a view template.
     */
    function view(string $view, array $data = []): string
    {
        return app(\Witals\Framework\Contracts\View\Factory::class)->make($view, $data)->render();
    }
}

if (!function_exists('dispatch')) {
    /**
     * Dispatch a job to the queue.
     */
    function dispatch(object $job): ?string
    {
        /** @var \Witals\Framework\Queue\QueueManager $queue */
        $queue = app(\Witals\Framework\Queue\QueueManager::class);

        return $queue->push($job);
    }
}

if (!function_exists('dispatch_later')) {
    /**
     * Dispatch a job to the queue after a delay.
     */
    function dispatch_later(\DateTimeInterface|\DateInterval|int $delay, object $job): ?string
    {
        /** @var \Witals\Framework\Queue\QueueManager $queue */
        $queue = app(\Witals\Framework\Queue\QueueManager::class);

        return $queue->later($delay, $job);
    }
}

if (!function_exists('redirect')) {
    /**
     * Create a redirect response.
     */
    function redirect(string $url, int $status = 302): \Witals\Framework\Http\Response
    {
        return \Witals\Framework\Http\Response::redirect($url, $status);
    }
}
