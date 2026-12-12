<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use App\Http\Controllers\WpRest\TemplatesController as BaseTemplatesController;

/**
 * BookPress-scoped Templates controller for /bookpress/{siteId}/wp-json/wp/v2/templates.
 *
 * Inherits full REST CRUD from TemplatesController, where RestController::themeRepository()
 * automatically resolves BookPressThemeRepository (Database: subsite_id -> theme -> slug,
 * falling back to content/themes/<theme>/templates/) whenever the request is under
 * /bookpress/{siteId}/wp-json/.
 */
final class BookPressTemplatesController extends BaseTemplatesController
{
}
