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
                $body = $this->body($request);
                $regions = is_array($body['regions'] ?? null) ? $body['regions'] : $body;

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
