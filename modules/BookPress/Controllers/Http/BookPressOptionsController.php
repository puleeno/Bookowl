<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use App\Http\Controllers\WpRest\OptionsController;

/**
 * BookPress-scoped OPTIONS handler for /bookpress/{siteId}/wp-json/* routes.
 *
 * The global OptionsController expects paths like /wp-json/wp/v2/templates,
 * but BookPress routes are /bookpress/{siteId}/wp-json/wp/v2/templates.
 * This controller strips the BookPress prefix before delegating to the
 * original allowFor logic.
 */
final class BookPressOptionsController extends OptionsController
{
    public function handle(Request $request): Response
    {
        $path = ltrim($request->path(), '/');
        $rel = preg_replace('#^bookpress/[^/]+/wp-json/#', '', $path) ?? $path;

        $allow = $this->allowForBookPress($rel);
        $headers = ['Allow' => implode(', ', $allow)];

        if ($rel === 'wp/v2/settings') {
            return $this->respond($this->settingsBody($allow), 200, $headers);
        }

        if ($allow === []) {
            return $this->error('rest_no_route', 'Invalid route.', 404);
        }

        return $this->respond((object) [], 200, $headers);
    }

    /**
     * @return list<string>
     */
    private function allowForBookPress(string $rel): array
    {
        $routes = [
            'wp/v2/settings' => ['GET', 'POST', 'PUT', 'PATCH'],
            'wp/v2/view-config' => ['GET'],
            'wp/v2/themes' => ['GET'],
            'wp/v2/themes/[^/]+' => ['GET'],
            'wp/v2/templates' => ['GET', 'POST'],
            'wp/v2/templates/lookup' => ['GET'],
            'wp/v2/templates/.+/revisions' => ['GET'],
            'wp/v2/templates/.+' => ['GET', 'PUT', 'PATCH', 'DELETE'],
            'wp/v2/template-parts' => ['GET', 'POST'],
            'wp/v2/template-parts/lookup' => ['GET'],
            'wp/v2/template-parts/.+/revisions' => ['GET'],
            'wp/v2/template-parts/.+' => ['GET', 'PUT', 'PATCH', 'DELETE'],
            'wp/v2/global-styles/[^/]+/revisions' => ['GET'],
            'wp/v2/global-styles/[^/]+' => ['GET', 'POST', 'PUT'],
            'wp/v2/global-styles/themes/[^/]+' => ['GET'],
            'wp/v2/global-styles/themes/[^/]+/variations' => ['GET'],
            'wp/v2/types' => ['GET'],
            'wp/v2/types/[^/]+' => ['GET'],
            'wp/v2/taxonomies' => ['GET'],
            'wp/v2/taxonomies/[^/]+' => ['GET'],
            'wp/v2/block-patterns/patterns' => ['GET'],
            'wp/v2/block-patterns/categories' => ['GET'],
            'wp/v2/posts' => ['GET'],
            'wp/v2/posts/[^/]+' => ['GET'],
            'wp/v2/pages' => ['GET'],
            'wp/v2/pages/[^/]+' => ['GET'],
            'wp/v2/blocks' => ['GET'],
            'wp/v2/blocks/[^/]+' => ['GET'],
            'wp/v2/navigation' => ['GET'],
            'wp/v2/navigation/[^/]+' => ['GET'],
            'wp/v2/media' => ['GET'],
            'wp/v2/media/[^/]+' => ['GET'],
            'wp/v2/categories' => ['GET'],
            'wp/v2/tags' => ['GET'],
            'wp/v2/users' => ['GET'],
            'wp/v2/users/me' => ['GET', 'POST', 'PUT'],
            'wp-block-editor/v1/settings' => ['GET'],
            'wp-block-editor/v1/assets' => ['GET'],
            'wp-block-editor/v1/navigation-fallback' => ['GET'],
            'wp/v2/[^/]+/[^/]+/revisions' => ['GET'],
        ];

        foreach ($routes as $pattern => $allow) {
            if (preg_match('#^' . $pattern . '$#', $rel) === 1) {
                return $allow;
            }
        }

        return [];
    }
}