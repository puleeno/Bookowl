<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Service;

/**
 * The OwlRoyalty API is reachable from two namespaces:
 *
 *  - /owlroyalty/api/…                   global namespace
 *  - /bookpress/api/{site}/owlroyalty/…  site-scoped namespace used by the
 *                                        BookPress sub-site dashboard, so a
 *                                        site's requests all stay under
 *                                        /bookpress/…
 *
 * The HTTP controllers dispatch on raw path segments (`owlroyalty`, `api`,
 * …), so both spellings are folded back into the canonical segment list
 * before matching — handlers, auth and responses are identical either way.
 */
final class ApiPath
{
    /**
     * @return list<string> canonical `/owlroyalty/api/…` path segments
     */
    public static function canonicalSegments(string $path): array
    {
        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $segment): bool => $segment !== '',
        ));

        $anchor = array_search('owlroyalty', $segments, true);
        if ($anchor === false || $anchor === 0) {
            // Already the global namespace (/owlroyalty/api/…).
            return $segments;
        }

        // Site-scoped form …/api/{site}/owlroyalty/<rest…>: the namespace sits
        // where "api" does in the global form, so rebuild the canonical prefix.
        if ($anchor >= 3 && ($segments[$anchor - 2] ?? '') === 'api') {
            return array_values(array_merge(
                ['owlroyalty', 'api'],
                array_slice($segments, $anchor + 1),
            ));
        }

        return $segments;
    }
}
