<?php

declare(strict_types=1);

namespace App\Http\Mappings;

use App\Contracts\Http\TemplateMappingPolicy;

/**
 * Template mapping policy driven by the config/templates.php mapping table.
 *
 * The mapping array is a simple path → template-name map loaded from config:
 *
 *   return [
 *       'mapping' => [
 *           '/'        => 'home',
 *           '/about'   => 'about',
 *           '/contact' => 'contact',
 *       ],
 *       'default' => 'index',
 *   ];
 *
 * Exact matches are tried first; the $default template is returned when no
 * entry matches and $default is non-null/non-empty.
 */
class ConfigMappingPolicy implements TemplateMappingPolicy
{
    /**
     * @param array<string, string> $mapping  Path → template name map
     * @param string|null           $default  Fallback template name (null = no fallback)
     */
    public function __construct(
        private readonly array  $mapping,
        private readonly ?string $default = null,
    ) {}

    public function match(string $path): ?string
    {
        // Exact match
        if (isset($this->mapping[$path])) {
            return $this->mapping[$path];
        }

        // Prefix match — longest prefix wins
        $best       = null;
        $bestLength = -1;

        foreach ($this->mapping as $prefix => $template) {
            if (
                str_starts_with($path, rtrim($prefix, '/') . '/')
                && strlen($prefix) > $bestLength
            ) {
                $best       = $template;
                $bestLength = strlen($prefix);
            }
        }

        if ($best !== null) {
            return $best;
        }

        // Default fallback
        return ($this->default !== null && $this->default !== '') ? $this->default : null;
    }
}
