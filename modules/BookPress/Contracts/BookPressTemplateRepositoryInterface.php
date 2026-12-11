<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface BookPressTemplateRepositoryInterface
{
    public const TYPE_TEMPLATE = 'wp_template';
    public const TYPE_PART = 'wp_template_part';
    public const TYPE_GLOBAL_STYLES = 'wp_global_styles';

    /**
     * Find a single template/part/styles row scoped by subsite -> theme -> slug.
     *
     * @return array<string, mixed>|null
     */
    public function findTemplate(string $subsiteId, string $theme, string $templateType, string $slug): ?array;

    /**
     * Load all rows for a subsite + theme + templateType keyed by slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public function findAllByTheme(string $subsiteId, string $theme, string $templateType): array;

    /**
     * Insert or update a template/part/styles record in the database.
     *
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    public function saveTemplate(
        string $businessId,
        string $storeId,
        string $subsiteId,
        string $theme,
        string $templateType,
        string $slug,
        string $content,
        array $meta = [],
    ): array;

    /**
     * Update only metadata (e.g. part area/title) for an existing template record,
     * or create a record carrying the theme content when none exists yet.
     *
     * @param array<string, mixed> $meta
     */
    public function saveMeta(
        string $businessId,
        string $storeId,
        string $subsiteId,
        string $theme,
        string $templateType,
        string $slug,
        array $meta,
        string $fallbackContent = '',
    ): void;

    /**
     * Delete a DB override so the subsite reverts to the theme default file.
     */
    public function deleteTemplate(string $subsiteId, string $theme, string $templateType, string $slug): bool;
}
