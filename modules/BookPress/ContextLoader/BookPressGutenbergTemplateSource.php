<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\ContextLoader;

use PrestoWorld\Gutenberg\Contracts\TemplateSourceInterface;
use PrestoWorld\Gutenberg\Templates\Template;
use PrestoWorld\Gutenberg\Templates\TemplatePart;
use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;

/**
 * 2-layer TemplateSource for BookPress subsites:
 *
 *   1. Priority: Database (subsite_id -> theme -> template_type -> slug)
 *   2. Default:  content/themes/{theme}/templates/{slug}.html (and parts/{slug}.html)
 */
final class BookPressGutenbergTemplateSource implements TemplateSourceInterface
{
    public function __construct(
        private readonly string $subsiteId,
        private readonly string $themeSlug,
        private readonly string $themeDir,
        private readonly BookPressTemplateRepositoryInterface $dbTemplates,
    ) {
    }

    public function findTemplate(string $slug): ?Template
    {
        if (!$this->isSafeSlug($slug)) {
            return null;
        }

        $row = $this->dbTemplates->findTemplate(
            $this->subsiteId,
            $this->themeSlug,
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            $slug,
        );

        if ($row !== null && isset($row['content'])) {
            return new Template(
                slug: $slug,
                content: (string) $row['content'],
                title: isset($row['meta']['title']) ? (string) $row['meta']['title'] : null,
            );
        }

        $file = rtrim($this->themeDir, '/') . '/templates/' . $slug . '.html';
        if (is_file($file)) {
            return new Template(
                slug: $slug,
                content: (string) file_get_contents($file),
                sourceFile: $file,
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

        foreach ($this->dbTemplates->findAllByTheme(
            $this->subsiteId,
            $this->themeSlug,
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
        ) as $slug => $row) {
            $templates[(string) $slug] = new Template(
                slug: (string) $slug,
                content: (string) ($row['content'] ?? ''),
                title: isset($row['meta']['title']) ? (string) $row['meta']['title'] : null,
            );
        }

        return $templates;
    }

    public function findPart(string $slug): ?TemplatePart
    {
        if (!$this->isSafeSlug($slug)) {
            return null;
        }

        $themeMeta = $this->themePartsMeta()[$slug] ?? [];

        $row = $this->dbTemplates->findTemplate(
            $this->subsiteId,
            $this->themeSlug,
            BookPressTemplateRepositoryInterface::TYPE_PART,
            $slug,
        );

        if ($row !== null && isset($row['content'])) {
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];

            return new TemplatePart(
                slug: $slug,
                content: (string) $row['content'],
                title: isset($meta['title']) ? (string) $meta['title'] : (isset($themeMeta['title']) ? (string) $themeMeta['title'] : null),
                area: isset($meta['area']) ? (string) $meta['area'] : (isset($themeMeta['area']) ? (string) $themeMeta['area'] : null),
            );
        }

        $file = rtrim($this->themeDir, '/') . '/parts/' . $slug . '.html';
        if (is_file($file)) {
            return new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($file),
                title: isset($themeMeta['title']) ? (string) $themeMeta['title'] : null,
                area: isset($themeMeta['area']) ? (string) $themeMeta['area'] : null,
                sourceFile: $file,
            );
        }

        return null;
    }

    public function allParts(): array
    {
        $parts = [];
        $themeMetaAll = $this->themePartsMeta();

        foreach (glob(rtrim($this->themeDir, '/') . '/parts/*.html') ?: [] as $file) {
            $slug = basename($file, '.html');
            $meta = $themeMetaAll[$slug] ?? [];
            $parts[$slug] = new TemplatePart(
                slug: $slug,
                content: (string) file_get_contents($file),
                title: isset($meta['title']) ? (string) $meta['title'] : null,
                area: isset($meta['area']) ? (string) $meta['area'] : null,
                sourceFile: $file,
            );
        }

        foreach ($this->dbTemplates->findAllByTheme(
            $this->subsiteId,
            $this->themeSlug,
            BookPressTemplateRepositoryInterface::TYPE_PART,
        ) as $slug => $row) {
            $slugStr = (string) $slug;
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
            $themeMeta = $themeMetaAll[$slugStr] ?? [];
            $parts[$slugStr] = new TemplatePart(
                slug: $slugStr,
                content: (string) ($row['content'] ?? ''),
                title: isset($meta['title']) ? (string) $meta['title'] : (isset($themeMeta['title']) ? (string) $themeMeta['title'] : null),
                area: isset($meta['area']) ? (string) $meta['area'] : (isset($themeMeta['area']) ? (string) $themeMeta['area'] : null),
            );
        }

        return $parts;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function themePartsMeta(): array
    {
        $themeJsonPath = rtrim($this->themeDir, '/') . '/theme.json';
        if (!is_file($themeJsonPath)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($themeJsonPath), true);
        if (!is_array($decoded) || !is_array($decoded['templateParts'] ?? null)) {
            return [];
        }

        $keyed = [];
        foreach ($decoded['templateParts'] as $part) {
            if (is_array($part) && isset($part['name'])) {
                $keyed[(string) $part['name']] = $part;
            }
        }

        return $keyed;
    }

    private function isSafeSlug(string $slug): bool
    {
        return $slug !== ''
            && preg_match('/^[A-Za-z0-9_-]+$/', $slug) === 1
            && !str_contains($slug, '..');
    }
}
