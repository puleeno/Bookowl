<?php

declare(strict_types=1);

namespace PrestoWorld\WpRest;

use PrestoWorld\Gutenberg\Contracts\TemplateSourceInterface;
use PrestoWorld\Gutenberg\Templates\Template;
use PrestoWorld\Gutenberg\Templates\TemplatePart;

/**
 * 2-layer file-based TemplateSource for PrestoWorld's Gutenberg kernel:
 *
 *   1. Priority: storage/contexts/{slug}.html (and storage/contexts/parts/{slug}.html)
 *   2. Default:  content/themes/{theme}/templates/{slug}.html (and parts/{slug}.html)
 *
 * Reads directly on demand (no stale in-memory cache across RoadRunner requests)
 * so saving a template or template part in the Site Editor takes effect immediately.
 */
final class LayeredGutenbergTemplateSource implements TemplateSourceInterface
{
    public function __construct(
        private readonly string $themeDir,
        private readonly string $storageDir,
    ) {
    }

    public function findTemplate(string $slug): ?Template
    {
        if (!$this->isSafeSlug($slug)) {
            return null;
        }

        $override = rtrim($this->storageDir, '/') . '/' . $slug . '.html';
        if (is_file($override)) {
            return new Template(
                slug: $slug,
                content: (string) file_get_contents($override),
                sourceFile: $override,
            );
        }

        $themeFile = rtrim($this->themeDir, '/') . '/templates/' . $slug . '.html';
        if (is_file($themeFile)) {
            return new Template(
                slug: $slug,
                content: (string) file_get_contents($themeFile),
                sourceFile: $themeFile,
            );
        }

        return null;
    }

    public function allTemplates(): array
    {
        $templates = [];

        foreach (glob(rtrim($this->themeDir, '/') . '/templates/*.html') ?: [] as $file) {
            $slug = basename($file, '.html');
            $templates[$slug] = new Template(
                slug: $slug,
                content: (string) file_get_contents($file),
                sourceFile: $file,
            );
        }

        foreach (glob(rtrim($this->storageDir, '/') . '/*.html') ?: [] as $file) {
            $slug = basename($file, '.html');
            $templates[$slug] = new Template(
                slug: $slug,
                content: (string) file_get_contents($file),
                sourceFile: $file,
            );
        }

        return $templates;
    }

    public function findPart(string $slug): ?TemplatePart
    {
        if (!$this->isSafeSlug($slug)) {
            return null;
        }

        $meta = $this->partMeta()[$slug] ?? [];

        $override = rtrim($this->storageDir, '/') . '/parts/' . $slug . '.html';
        if (is_file($override)) {
            return new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($override),
                title: isset($meta['title']) ? (string) $meta['title'] : null,
                area: isset($meta['area']) ? (string) $meta['area'] : null,
                sourceFile: $override,
            );
        }

        $themeFile = rtrim($this->themeDir, '/') . '/parts/' . $slug . '.html';
        if (is_file($themeFile)) {
            return new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($themeFile),
                title: isset($meta['title']) ? (string) $meta['title'] : null,
                area: isset($meta['area']) ? (string) $meta['area'] : null,
                sourceFile: $themeFile,
            );
        }

        return null;
    }

    public function allParts(): array
    {
        $parts = [];
        $allMeta = $this->partMeta();

        foreach (glob(rtrim($this->themeDir, '/') . '/parts/*.html') ?: [] as $file) {
            $slug = basename($file, '.html');
            $meta = $allMeta[$slug] ?? [];
            $parts[$slug] = new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($file),
                title: isset($meta['title']) ? (string) $meta['title'] : null,
                area: isset($meta['area']) ? (string) $meta['area'] : null,
                sourceFile: $file,
            );
        }

        foreach (glob(rtrim($this->storageDir, '/') . '/parts/*.html') ?: [] as $file) {
            $slug = basename($file, '.html');
            $meta = $allMeta[$slug] ?? [];
            $parts[$slug] = new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($file),
                title: isset($meta['title']) ? (string) $meta['title'] : null,
                area: isset($meta['area']) ? (string) $meta['area'] : null,
                sourceFile: $file,
            );
        }

        return $parts;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function partMeta(): array
    {
        $themeMeta = [];
        $themeJsonPath = rtrim($this->themeDir, '/') . '/theme.json';
        if (is_file($themeJsonPath)) {
            $decoded = json_decode((string) file_get_contents($themeJsonPath), true);
            if (is_array($decoded) && is_array($decoded['templateParts'] ?? null)) {
                foreach ($decoded['templateParts'] as $part) {
                    if (is_array($part) && isset($part['name'])) {
                        $themeMeta[(string) $part['name']] = $part;
                    }
                }
            }
        }

        $userMeta = [];
        $userMetaPath = rtrim($this->storageDir, '/') . '/parts/meta.json';
        if (is_file($userMetaPath)) {
            $decoded = json_decode((string) file_get_contents($userMetaPath), true);
            if (is_array($decoded)) {
                $userMeta = $decoded;
            }
        }

        return $userMeta + $themeMeta;
    }

    private function isSafeSlug(string $slug): bool
    {
        return $slug !== ''
            && preg_match('/^[A-Za-z0-9_-]+$/', $slug) === 1
            && !str_contains($slug, '..');
    }
}
