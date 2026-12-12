<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\ContextLoader;

use PrestoWorld\Core\Cache\CacheInvalidation;
use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;
use PrestoWorld\WpRest\ThemeRepository;

/**
 * BookPress subsite-scoped ThemeRepository for `/bookpress/{siteId}/wp-json/*`.
 *
 * Overrides template, template-part, and global-styles persistence to use the
 * BookPress 2-layer architecture:
 *   1. Priority: Database (subsite_id -> theme -> slug)
 *   2. Default:  content/themes/<theme name>/
 *
 * Never reads from or writes to global `storage/contexts/`.
 */
final class BookPressThemeRepository extends ThemeRepository
{
    public function __construct(
        string $themeDir,
        string $stylesheet,
        string $storageDir,
        private readonly string $subsiteId,
        private readonly string $businessId,
        private readonly string $storeId,
        private readonly BookPressTemplateRepositoryInterface $dbTemplates,
    ) {
        parent::__construct($themeDir, $stylesheet, $storageDir);
    }

    public function subsiteId(): string
    {
        return $this->subsiteId;
    }

    public function partMeta(): array
    {
        $themeMeta = $this->templatePartsMeta();
        $dbMeta = [];

        foreach ($this->dbTemplates->findAllByTheme(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
        ) as $slug => $row) {
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
            if ($meta !== []) {
                $dbMeta[(string) $slug] = $meta + ['name' => (string) $slug];
            }
        }

        return $dbMeta + $themeMeta;
    }

    public function savePartMeta(string $slug, array $meta): void
    {
        if (!$this->isValidSlug($slug)) {
            return;
        }

        $clean = [];
        foreach (['area', 'title'] as $key) {
            if (isset($meta[$key]) && $meta[$key] !== '' && $meta[$key] !== null) {
                $clean[$key] = is_array($meta[$key])
                    ? (string) ($meta[$key]['raw'] ?? $meta[$key]['rendered'] ?? '')
                    : (string) $meta[$key];
            }
        }

        if ($clean === []) {
            return;
        }

        $clean['name'] = $slug;
        $fallbackContent = $this->readThemePartFile($slug) ?? '';

        $this->dbTemplates->saveMeta(
            $this->businessId,
            $this->storeId,
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
            $slug,
            $clean,
            $fallbackContent,
        );

        CacheInvalidation::onContentChange('part-meta');
    }

    public function templateFiles(): array
    {
        $files = [];

        // 1. Default theme templates: themes/<theme>/templates/*.html
        foreach (glob($this->themeDir() . '/templates/*.html') ?: [] as $path) {
            $slug = basename($path, '.html');
            $files[$slug] = (string) file_get_contents($path);
        }

        // 2. Database overrides win: subsite_id -> theme -> slug
        foreach ($this->dbTemplates->findAllByTheme(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
        ) as $slug => $row) {
            $files[(string) $slug] = (string) ($row['content'] ?? '');
        }

        return $files;
    }

    public function partFiles(): array
    {
        $files = [];

        foreach (glob($this->themeDir() . '/parts/*.html') ?: [] as $path) {
            $slug = basename($path, '.html');
            $files[$slug] = (string) file_get_contents($path);
        }

        foreach ($this->dbTemplates->findAllByTheme(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
        ) as $slug => $row) {
            $files[(string) $slug] = (string) ($row['content'] ?? '');
        }

        return $files;
    }

    public function templateContent(string $slug): ?string
    {
        if (!$this->isValidSlug($slug)) {
            return null;
        }

        $row = $this->dbTemplates->findTemplate(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            $slug,
        );

        if ($row !== null && isset($row['content'])) {
            return (string) $row['content'];
        }

        $path = $this->themeDir() . '/templates/' . $slug . '.html';

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function partContent(string $slug): ?string
    {
        if (!$this->isValidSlug($slug)) {
            return null;
        }

        $row = $this->dbTemplates->findTemplate(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
            $slug,
        );

        if ($row !== null && isset($row['content'])) {
            return (string) $row['content'];
        }

        return $this->readThemePartFile($slug);
    }

    public function writeTemplate(string $slug, string $content): bool
    {
        if (!$this->isValidSlug($slug)) {
            return false;
        }

        $saved = $this->dbTemplates->saveTemplate(
            $this->businessId,
            $this->storeId,
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            $slug,
            $content,
        );

        if ($saved !== []) {
            CacheInvalidation::onContentChange('template');
            return true;
        }

        return false;
    }

    public function writePart(string $slug, string $content): bool
    {
        if (!$this->isValidSlug($slug)) {
            return false;
        }

        $saved = $this->dbTemplates->saveTemplate(
            $this->businessId,
            $this->storeId,
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
            $slug,
            $content,
        );

        if ($saved !== []) {
            CacheInvalidation::onContentChange('part');
            return true;
        }

        return false;
    }

    public function deleteTemplate(string $slug): bool
    {
        if (!$this->isValidSlug($slug)) {
            return false;
        }

        $deleted = $this->dbTemplates->deleteTemplate(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
            $slug,
        );

        if ($deleted) {
            CacheInvalidation::onContentChange('template-delete');
        }

        return true;
    }

    public function deletePart(string $slug): bool
    {
        if (!$this->isValidSlug($slug)) {
            return false;
        }

        $deleted = $this->dbTemplates->deleteTemplate(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_PART,
            $slug,
        );

        if ($deleted) {
            CacheInvalidation::onContentChange('part-delete');
        }

        return true;
    }

    public function hasTemplateOverride(string $slug): bool
    {
        return $this->isValidSlug($slug)
            && $this->dbTemplates->findTemplate(
                $this->subsiteId,
                $this->stylesheet(),
                BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
                $slug,
            ) !== null;
    }

    public function hasPartOverride(string $slug): bool
    {
        return $this->isValidSlug($slug)
            && $this->dbTemplates->findTemplate(
                $this->subsiteId,
                $this->stylesheet(),
                BookPressTemplateRepositoryInterface::TYPE_PART,
                $slug,
            ) !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function loadGlobalStyles(): ?array
    {
        $row = $this->dbTemplates->findTemplate(
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_GLOBAL_STYLES,
            'global-styles',
        );

        if ($row === null || !isset($row['content'])) {
            return null;
        }

        try {
            $decoded = json_decode((string) $row['content'], true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : null;
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveGlobalStyles(array $data): bool
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $saved = $this->dbTemplates->saveTemplate(
            $this->businessId,
            $this->storeId,
            $this->subsiteId,
            $this->stylesheet(),
            BookPressTemplateRepositoryInterface::TYPE_GLOBAL_STYLES,
            'global-styles',
            $json,
        );

        if ($saved !== []) {
            CacheInvalidation::onContentChange('global-styles');
            return true;
        }

        return false;
    }

    private function readThemePartFile(string $slug): ?string
    {
        $path = $this->themeDir() . '/parts/' . $slug . '.html';

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    private function isValidSlug(string $slug): bool
    {
        return $slug !== ''
            && preg_match('/^[A-Za-z0-9_-]+$/', $slug) === 1
            && !str_contains($slug, '..');
    }
}
