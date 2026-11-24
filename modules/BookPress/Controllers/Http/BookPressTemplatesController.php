<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use App\Http\Controllers\WpRest\TemplatesController as BaseTemplatesController;
use PrestoWorld\WpRest\ThemeRepository;
use PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader;
use Witals\Framework\Http\Request;

/**
 * BookPress-scoped Templates controller for /bookpress/{siteId}/wp-json/wp/v2/templates.
 *
 * Reads/writes templates from the BookPress subsite's theme directory
 * instead of the global active theme.
 */
final class BookPressTemplatesController extends BaseTemplatesController
{
    protected ?ThemeRepository $theme = null;

    protected function themeRepository(): ThemeRepository
    {
        if ($this->theme !== null) {
            return $this->theme;
        }

        $siteId = $this->extractSiteId();

        if ($siteId !== '') {
            try {
                $loader = app(\PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader::class);
                $themeDir = $loader->resolveThemeDirForSubsite($siteId);
                $stylesheet = basename($themeDir);
                $storageDir = app()->basePath('storage/contexts');
                $this->theme = new ThemeRepository($themeDir, $stylesheet, $storageDir);
                return $this->theme;
            } catch (\Throwable $e) {
                // Fall through to default
            }
        }

        $this->theme = parent::themeRepository();
        return $this->theme;
    }

    private function extractSiteId(): string
    {
        $path = ltrim($_SERVER['REQUEST_URI'] ?? '', '/');
        if (preg_match('#^bookpress/([^/]+)/wp-json/#', $path, $matches)) {
            return $matches[1];
        }
        return '';
    }
}