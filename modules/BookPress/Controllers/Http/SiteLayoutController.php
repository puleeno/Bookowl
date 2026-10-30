<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * BookPress sub-site layout API — reads/writes the Gutenberg layout for one
 * sub-site + page type. Layouts are stored per-subsite so full-site editing
 * (WordPress-like) never bleeds between sub-sites.
 *
 *   GET  /bookpress/api/{siteId}/layout/{pageType}
 *   PUT  /bookpress/api/{siteId}/layout/{pageType}
 */
final class SiteLayoutController extends AbstractSiteController
{
    /** Page types a sub-site may edit. */
    private const PAGE_TYPES = ['home', 'catalog', 'vouchers', 'about'];

    public function __construct(
        SiteContextResolver $sites,
        private BookPressContextLoader $loader,
    ) {
        parent::__construct($sites);
    }

    public function handle(Request $request, string $siteId, string $pageType): Response
    {
        if (($denied = $this->authorize($request, $siteId)) !== null) {
            return $denied;
        }

        if (!in_array($pageType, self::PAGE_TYPES, true)) {
            return $this->error('Page type không hợp lệ: ' . $pageType, 400);
        }

        try {
            $method = strtoupper($request->method());

            if ($method === 'GET') {
                return $this->ok([
                    'page_type' => $pageType,
                    'regions' => $this->loader->getLayout($this->subsiteId(), $pageType),
                ]);
            }

            if ($method === 'PUT' || $method === 'POST') {
                $rawBody = method_exists($request, 'body') ? $request->body() : null;
                if (is_string($rawBody) && $rawBody !== '') {
                    $contentLength = (int) ($request->header('Content-Length') ?? $request->server('CONTENT_LENGTH') ?? 0);
                    if ($contentLength > 0 && strlen($rawBody) < $contentLength) {
                        return $this->error('Request body bị cắt ngắn (truncated). Vui lòng thử lại hoặc giảm kích thước layout.', 413);
                    }
                    $decoded = json_decode($rawBody, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        return $this->error('JSON không hợp lệ: ' . json_last_error_msg(), 400);
                    }
                    if (is_array($decoded)) {
                        $body = $decoded;
                    } else {
                        $body = $this->body($request);
                    }
                } else {
                    $body = $this->body($request);
                }

                $regions = is_array($body['regions'] ?? null) ? $body['regions'] : $body;

                // If editor sends HTML block markup (string content), try to normalize
                if (is_array($regions)) {
                    // Check if it's actually HTML string wrapped differently
                    foreach ($regions as $k => $v) {
                        if (is_string($v) && (str_contains($v, '<!-- wp:') || str_contains($v, '<div') || str_contains($v, '<p'))) {
                            // keep as-is; base loader will handle if it's in expected format
                        }
                    }
                }

                $saved = $this->loader->saveLayout($this->subsiteId(), $pageType, $regions);

                return $this->ok([
                    'saved' => $saved,
                    'page_type' => $pageType,
                    'regions' => $this->loader->getLayout($this->subsiteId(), $pageType),
                ]);
            }

            return $this->error('Method not allowed', 405);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }
}
