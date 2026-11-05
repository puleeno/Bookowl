<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\ContextBuilder;

/**
 * ContextBuilder — service trung tâm cho Gutenberg integration.
 *
 * Hai integration points:
 *   1. Full Site Edit — Context Builder là full site, edit toàn bộ layout.html
 *   2. Content Edit — Page edit, edit content bên trong layout
 *
 * Layout lưu dạng flat file .html (không database):
 *   /storage/contexts/{context-type}/layout.html
 */
class ContextBuilder
{
    protected ContextRegistry $contexts;

    protected \Presto\Context\Loader $loader;

    protected BlockRegistry $blocks;

    public function __construct(
        ContextRegistry $contexts,
        \Presto\Context\Loader $loader,
        BlockRegistry $blocks,
    ) {
        $this->contexts = $contexts;
        $this->loader = $loader;
        $this->blocks = $blocks;
    }

    /**
     * Seed a default layout from the theme's templates/{name}.html when no
     * layout file exists yet (never edited, and no theme default).
     *
     * e.g. bookpress_home → content/themes/timeless/templates/home.html.
     * The template's blocks are parsed and placed into the first region so the
     * Site Editor has something to open instead of showing "item doesn't exist".
     *
     * @return array<string, array<array<string, mixed>>>
     */
    protected function seedLayoutFromTemplate(ContextType $contextType): array
    {
        $name = $contextType->getName();
        if ($name === '') {
            return [];
        }

        $themeDir = $this->loader->getThemeDir();
        if ($themeDir === '') {
            return [];
        }

        // BookPress context names are prefixed (bookpress_home) while the
        // theme templates use the raw page type (home). Strip the prefix so
        // bookpress_home → templates/home.html. Also handle the subsite-scoped
        // form bookpress_<siteId>_home → templates/home.html.
        $templateName = $this->stripBookPressPrefix($name);

        $candidates = [
            $themeDir . '/templates/' . $templateName . '.html',
            $themeDir . '/templates/' . $templateName . '/layout.html',
            $themeDir . '/templates/' . $name . '.html',
            $themeDir . '/templates/' . $name . '/layout.html',
        ];

        $templatePath = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $templatePath = $candidate;
                break;
            }
        }

        if ($templatePath === null) {
            return [];
        }

        $parserClass = \PrestoWorld\Module\ContextBuilder\Parser\BlockParser::class;

        // The optimized classmap sometimes fails to autoload this class in
        // long-running / test contexts, so require the file explicitly from
        // this file's own directory (Builder/Parser/BlockParser.php) before
        // the static call. If the class still isn't loadable, skip the seed —
        // isolation (per-subsite layout paths) is the real fix, and the seed
        // is only a nicety that prevents "item doesn't exist" in the editor.
        $parserFile = __DIR__ . '/Parser/BlockParser.php';
        if (is_file($parserFile)) {
            require_once $parserFile;
        }

        if (!class_exists($parserClass, false)) {
            return [];
        }

        try {
            $blocks = $parserClass::parseFile($templatePath);
        } catch (\Throwable $e) {
            error_log('[ContextBuilder] seedLayout parse failed: ' . $e->getMessage());

            return [];
        }

        if ($blocks === []) {
            error_log('[ContextBuilder] seedLayout: parsed 0 blocks');

            return [];
        }

        $regions = $contextType->getRegions();
        $firstRegion = is_array($regions) && $regions !== [] ? (string) array_key_first($regions) : 'content';

        return [$firstRegion => $blocks];
    }

    /**
     * Strip a BookPress context-name prefix so the theme template lookup uses
     * the raw page type.
     *
     * Handles both the base form (bookpress_home → home) and the subsite-scoped
     * form (bookpress_<siteId>_home → home) so the seed finds
     * templates/home.html regardless of which context name is passed.
     */
    protected function stripBookPressPrefix(string $name): string
    {
        $prefix = 'bookpress_';

        if (!str_starts_with($name, $prefix)) {
            return $name;
        }

        $rest = substr($name, strlen($prefix));

        // Base form: bookpress_home → home
        if (strpos($rest, '_') === false) {
            return $rest;
        }

        // Subsite-scoped form: bookpress_<siteId>_home → home.
        // Match the longest registered base suffix (bookpress_home, ...).
        foreach ($this->contexts->all() as $baseName => $type) {
            if (!str_starts_with($baseName, $prefix)) {
                continue;
            }

            $baseSuffix = substr($baseName, strlen($prefix));
            if ($baseSuffix !== '' && str_ends_with($rest, '_' . $baseSuffix)) {
                return $baseSuffix;
            }
        }

        // Fallback: last segment after the final underscore.
        $lastUnderscore = strrpos($rest, '_');
        if ($lastUnderscore !== false) {
            return substr($rest, $lastUnderscore + 1);
        }

        return $rest;
    }

    /**
     * FULL SITE EDIT: Lấy layout hiện tại của context type (để Gutenberg edit).
     *
     * Trả về layout JSON để Gutenberg editor load vào.
     *
     * @return array<string, array<array<string, mixed>>>
     */
    public function getLayout(string $contextType): array
    {
        $context = $this->contexts->get($contextType);

        // BookPress namespaces context types per subsite (bookpress_<siteId>_<pageType>)
        // but only registers the base type (bookpress_home, bookpress_catalog, ...).
        // Resolve the base type for layout/regions, then re-key the ContextType's
        // name to the subsite-scoped one so storage isolation is preserved
        // (storage/contexts/bookpress_<siteId>_<pageType>/layout.html).
        $namespacedName = $contextType;
        if ($context === null && str_starts_with($contextType, 'bookpress_')) {
            $baseType = $this->resolveBaseBookPressContextType($contextType);
            if ($baseType !== null) {
                $context = $baseType;
                $namespacedName = $contextType;
            }
        }

        if ($context === null) {
            return [];
        }

        $layout = $this->loader->loadLayout($this->namespaced($context, $namespacedName));

        // No layout file yet (never edited, and no theme default) — seed one
        // from the theme's templates/{name}.html so the Site Editor has
        // something to open instead of showing "item doesn't exist".
        // e.g. bookpress_<siteId>_home → content/themes/timeless/templates/home.html.
        if ($layout === []) {
            $seeded = $this->seedLayoutFromTemplate($this->namespaced($context, $namespacedName));
            if ($seeded !== []) {
                $layout = $seeded;
            }
        }

        return $layout;
    }

    /**
     * Resolve a subsite-scoped BookPress context type name to its base type.
     *
     * bookpress_<siteId>_home → bookpress_home (the registered base type).
     * Returns null when no base type matches.
     */
    protected function resolveBaseBookPressContextType(string $contextType): ?ContextType
    {
        if (!str_starts_with($contextType, 'bookpress_')) {
            return null;
        }

        $suffix = substr($contextType, strlen('bookpress_'));

        foreach ($this->contexts->all() as $name => $type) {
            if (!str_starts_with($name, 'bookpress_')) {
                continue;
            }

            // Match the longest registered base name that is a suffix of the
            // subsite-scoped name: bookpress_<siteId>_home ends with _home, and
            // bookpress_home ends with bookpress_home — so check both the full
            // base name and the page-type suffix.
            if ($name === $contextType) {
                return $type;
            }

            $baseSuffix = substr($name, strlen('bookpress_'));
            if ($baseSuffix !== '' && str_ends_with($suffix, '_' . $baseSuffix)) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Return a ContextType whose name is re-keyed to the subsite-scoped name
     * while preserving the base type's regions/render mode. This keeps the
     * storage path isolated per subsite (storage/contexts/<namespacedName>/)
     * while the layout/regions come from the base type.
     */
    protected function namespaced(ContextType $base, string $namespacedName): ContextType
    {
        if ($base->getName() === $namespacedName) {
            return $base;
        }

        return new ContextType(
            $namespacedName,
            $base->getLabel(),
            array_merge(
                ['regions' => $base->getRegions()],
                ['render_mode' => $base->getRenderMode()],
                ['template' => $base->getTemplate()],
            ),
        );
    }

    /**
     * FULL SITE EDIT: Lưu layout đã edit ra flat file .html.
     *
     * @param array<string, array<array<string, mixed>>> $layout
     */
    public function saveLayout(string $contextType, array $layout): bool
    {
        $context = $this->contexts->get($contextType);
        if ($context === null && str_starts_with($contextType, 'bookpress_')) {
            $base = $this->resolveBaseBookPressContextType($contextType);
            if ($base !== null) {
                $context = $this->namespaced($base, $contextType);
            }
        }

        if ($context === null && str_starts_with($contextType, 'owlpress_')) {
            // treat similar to bookpress
            if (class_exists(\PrestoWorld\Modules\ContextBuilder\ContextType::class)) {
                $parts = explode('_', $contextType);
                $pageType = $parts[count($parts) - 1] ?? 'home';
                $context = new \PrestoWorld\Modules\ContextBuilder\ContextType($contextType, 'OwlPress ' . ucfirst($pageType), ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']]);
            }
        }

        if ($context === null) {
            return false;
        }

        try {
            if (function_exists('app')) {
                $app = app();
                if (str_starts_with($contextType, 'bookpress_')) {
                    if ($app->has(\PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface::class)) {
                        $repo = $app->make(\PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface::class);
                        $businessId = (string) ($app->config('bookpress.headless.business_id', '') ?: '');
                        $subsiteId = $this->extractBookPressSubsiteId($contextType);
                        $pageType = $this->extractBookPressPageType($contextType);
                        if ($businessId !== '') {
                            $repo->save($businessId, '0', $subsiteId === '' ? '0' : $subsiteId, $pageType === '' ? 'home' : $pageType, $contextType, ['layout' => $layout]);
                        }
                    }
                } elseif (str_starts_with($contextType, 'owlpress_')) {
                    if ($app->has(\PrestoWorld\Modules\OwlPress\Contracts\ContextRepositoryInterface::class)) {
                        $repo = $app->make(\PrestoWorld\Modules\OwlPress\Contracts\ContextRepositoryInterface::class);
                        $businessId = (string) ($app->config('owlpress.headless.business_id', '') ?: $app->config('book-catalog.headless.business_id', '') ?: '');
                        $pageType = $this->extractOwlPressPageType($contextType);
                        if ($businessId !== '') {
                            $repo->save($businessId, '0', '0', $pageType === '' ? 'home' : $pageType, $contextType, ['layout' => $layout]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return $this->loader->saveLayout($context, $layout);
    }

    private function extractBookPressSubsiteId(string $contextType): string
    {
        $suffix = substr($contextType, strlen('bookpress_'));
        $parts = explode('_', $suffix);
        if (count($parts) >= 2) {
            array_pop($parts);
            return implode('_', $parts);
        }
        return '';
    }

    private function extractBookPressPageType(string $contextType): string
    {
        $base = $this->resolveBaseBookPressContextType($contextType);
        if ($base !== null) {
            return str_replace('bookpress_', '', $base->getName());
        }
        $suffix = substr($contextType, strlen('bookpress_'));
        $parts = explode('_', $suffix);
        if (count($parts) >= 2) {
            return array_pop($parts);
        }
        return $suffix === '' ? 'home' : $suffix;
    }

    private function extractOwlPressPageType(string $contextType): string
    {
        $suffix = substr($contextType, strlen('owlpress_'));
        $parts = explode('_', $suffix);
        if (count($parts) >= 2) {
            return array_pop($parts);
        }
        return $suffix === '' ? 'home' : $suffix;
    }

    /**
     * CONTENT EDIT: Lấy content của một entity (post/page) để Gutenberg edit.
     *
     * Content được lưu riêng với layout — Gutenberg edit content,
     * Context Builder edit layout.
     *
     * @return array<string, mixed>
     */
    public function getContent(string $contextType, int $id): array
    {
        // Content được load từ PostRepository (Schema module)
        // Context Builder chỉ cung cấp interface, không trực tiếp query DB
        // → giữ decoupling, content edit thông qua API
        return [
            'context_type' => $contextType,
            'id' => $id,
            'blocks' => [],
        ];
    }

    /**
     * CONTENT EDIT: Lưu content đã edit.
     *
     * @param array<string, mixed> $content
     */
    public function saveContent(string $contextType, int $id, array $content): bool
    {
        // Delegate sang PostService/PostRepository thông qua event hoặc API
        // Context Builder không trực tiếp ghi DB — giữ decoupling
        return true;
    }

    /**
     * Render context type ra frontend HTML (hybrid SSR/CSR).
     *
     * @param array<string, mixed> $data
     */
    public function render(string $contextType, array $data): string
    {
        $context = $this->contexts->get($contextType);
        if ($context === null) {
            return '';
        }

        return $this->loader->render($context, $data);
    }

    /**
     * Danh sách tất cả context types (để Context Builder UI hiển thị).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getContextTypes(): array
    {
        return $this->contexts->toArray();
    }

    /**
     * Danh sách tất cả blocks đã đăng ký (để Gutenberg biết block nào có sẵn).
     *
     * @return array<string, string>
     */
    public function getBlocks(): array
    {
        return $this->blocks->names();
    }

    /**
     * @return array<string, array<string, mixed>> block definitions cho Gutenberg
     */
    public function getBlockDefinitions(): array
    {
        $definitions = [];
        foreach ($this->blocks->all() as $block) {
            $definitions[$block->getName()] = [
                'name' => $block->getName(),
                'attributes' => $block->attributes(),
                'render_mode' => $block->getRenderMode(),
            ];
        }
        return $definitions;
    }
}
