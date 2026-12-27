<?php

declare(strict_types=1);

namespace Presto\Context;

use PrestoWorld\Gutenberg\Contracts\BlockRendererInterface;
use PrestoWorld\Gutenberg\Contracts\ParserInterface;
use PrestoWorld\Gutenberg\Parser\BlockSerializer;
use PrestoWorld\Gutenberg\Rendering\BlockRenderer;
use PrestoWorld\Modules\ContextBuilder\ContextType;

/**
 * ContextLoader — render layout cho context type ra frontend.
 *
 * FILE STORAGE — chỉ chấp nhận 2 loại file:
 *   1. Default template → nằm trong THEME:
 *      /themes/{theme}/templates/{context-type}/template-canvas.php
 *      /themes/{theme}/templates/{context-type}/render.php
 *   2. File đã chỉnh sửa → nằm trong STORAGE:
 *      /storage/contexts/{context-type}/layout.html
 *
 * Resolve order: STORAGE (user-edited) → THEME (default) → fallback.
 *
 * render.php là con của template-canvas.php:
 *   template-canvas.php (parent canvas — HTML shell, regions)
 *       └── render.php (child — render layout cho context type)
 *
 * Hybrid render: tuỳ thuộc vào settings.render_mode của từng block
 * mà render SSR (PHP) hoặc CSR (placeholder + Bridge.js fetch).
 *
 * THROW EXCEPTION nếu có thành phần chưa hỗ trợ compile.
 */
class Loader
{
    protected \PrestoWorld\Modules\ContextBuilder\BlockRegistry $blocks;

    protected string $storageDir;

    protected string $themeDir;

    protected ?BlockRenderer $blockRenderer = null;

    protected ?ParserInterface $blockParser = null;

    /** @var array<string, bool> */
    protected array $unsupportedBlocks = [];

    public function __construct(\PrestoWorld\Modules\ContextBuilder\BlockRegistry $blocks, string $storageDir, string $themeDir = '')
    {
        $this->blocks = $blocks;
        $this->storageDir = $storageDir;
        $this->themeDir = $themeDir;
    }

    /**
     * Set the BlockRenderer (gutenberg-core engine) for rendering parsed blocks.
     */
    public function setBlockRenderer(BlockRenderer $blockRenderer): void
    {
        $this->blockRenderer = $blockRenderer;
    }

    /**
     * Set the block parser used when rendering through BlockRenderer.
     *
     * The Gutenberg parser normalizes core block names (e.g. `group` →
     * `core/group`), which is required so the block registry can resolve
     * the correct block type (template-part, query, ...).
     */
    public function setBlockParser(ParserInterface $blockParser): void
    {
        $this->blockParser = $blockParser;
    }

    /**
     * Render toàn bộ context type ra HTML.
     *
     * Layout được load từ flat file .html trong STORAGE (hoặc THEME default).
     *
     * @param ContextType $contextType
     * @param array<string, mixed> $data dữ liệu context (post, terms, ...)
     * @return string HTML hoàn chỉnh
     * @throws UnsupportedBlockException nếu có block chưa hỗ trợ
     */
    public function render(ContextType $contextType, array $data): string
    {
        $layout = $this->loadLayout($contextType);
        $regions = $this->renderRegions($contextType, $layout, $data);

        return $this->renderCanvas($contextType, $data, $regions);
    }

    /**
     * Render template file (HTML with block comments).
     *
     * @param string $templatePath
     * @param array<string, mixed> $data
     * @return string
     * @throws UnsupportedBlockException                                            legacy path: an unsupported block type
     * @throws \PrestoWorld\Gutenberg\Exceptions\BlockNotRegisteredException        blockRenderer path: block type not registered
     * @throws \PrestoWorld\Gutenberg\Exceptions\TemplateNotFoundException           blockRenderer path: an unresolvable template-part/pattern slug
     */
    public function renderTemplate(string $templatePath, array $data = []): string
    {
        $resolvedPath = $this->resolveTemplatePath($templatePath);

        if ($resolvedPath === null) {
            throw new \RuntimeException("Template not found: $templatePath");
        }

        if ($this->blockRenderer !== null) {
            $parser = $this->blockParser ?? new BlockSerializer();

            $t0 = hrtime(true);
            $content = (string) file_get_contents($resolvedPath);
            $t1 = hrtime(true);
            $blocks = $parser->parse($content);
            $t2 = hrtime(true);
            $html = \App\Gutenberg\Responsive\ResponsiveCss::render(
                fn (): string => $this->blockRenderer->render($blocks, $this->singularContext($data))
            );
            $t3 = hrtime(true);

            if (self::renderTimingEnabled()) {
                $loadMs = ($t1 - $t0) / 1e6;
                $parseMs = ($t2 - $t1) / 1e6;
                $renderMs = ($t3 - $t2) / 1e6;

                file_put_contents('/tmp/render-timing.log', sprintf(
                    '[render-timing] %s load=%.3fms parse=%.3fms render=%.3fms',
                    $templatePath,
                    $loadMs,
                    $parseMs,
                    $renderMs,
                ) . "\n", FILE_APPEND);
            }

            \PrestoWorld\Core\Cache\RenderTiming::record(
                $templatePath,
                ($t1 - $t0) / 1e6,
                ($t2 - $t1) / 1e6,
                ($t3 - $t2) / 1e6,
            );

            return $html;
        }

        // Fallback: render blocks manually through the Builder block registry.
        $blocks = $this->parseLegacy($resolvedPath);

        return $this->renderParsedBlocks($blocks, $data);
    }

    /**
     * Chi tiết per-request ra /tmp/render-timing.log — chỉ khi env
     * PW_RENDER_TIMING=1 (debug). Aggregate cho dashboard luôn được ghi
     * qua RenderTiming (không phụ thuộc env này).
     */
    protected static function renderTimingEnabled(): bool
    {
        static $enabled = null;

        if ($enabled === null) {
            $enabled = getenv('PW_RENDER_TIMING') === '1';
        }

        return $enabled;
    }
    /**
     * Legacy block-comment parser (fallback when no gutenberg-core renderer
     * has been injected). Keeps the Builder's flat-array contract.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseLegacy(string $resolvedPath): array
    {
        if (class_exists(\PrestoWorld\Modules\ContextBuilder\Parser\BlockParser::class)) {
            return \PrestoWorld\Modules\ContextBuilder\Parser\BlockParser::parseFile($resolvedPath);
        }

        throw new \RuntimeException(
            'No block renderer injected and legacy ContextBuilder BlockParser is unavailable.'
        );
    }

    /**
     * Whether the theme (or storage) provides the given template.
     */
    public function supports(string $template): bool
    {
        return $this->resolveTemplatePath($template) !== null;
    }

    /**
     * Expose a singular post row to post-* block handlers.
     *
     * For singular templates (single/page) the app passes the resolved post
     * row as the render data. Post-title/post-content/... read it from block
     * context, so wrap the row under `post` (+ derived postId/postType) here
     * rather than mutating shared render state.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function singularContext(array $data): array
    {
        if (!isset($data['id']) && !isset($data['title']) && !isset($data['post_title'])) {
            return $data;
        }

        $data['post'] = $data;
        $data['postId'] = (int) ($data['id'] ?? 0);
        $data['postType'] = $data['type'] ?? $data['post_type'] ?? $data['postType'] ?? 'post';

        return $data;
    }

    /**
     * Render parsed blocks manually (when BlockRenderer is not available).
     *
     * @param array<int, array<string, mixed>> $blocks
     * @param array<string, mixed> $data
     * @return string
     * @throws UnsupportedBlockException
     */
    protected function renderParsedBlocks(array $blocks, array $data): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderParsedBlock($block, $data);
        }
        return $html;
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $data
     * @return string
     * @throws UnsupportedBlockException
     */
    protected function renderParsedBlock(array $block, array $data): string
    {
        $blockName = $block['blockName'] ?? null;

        // Text block
        if ($blockName === null) {
            return $block['innerHTML'] ?? '';
        }

        // Check if block is supported
        $blockInstance = $this->blocks->get($blockName);
        if ($blockInstance === null) {
            // Throw exception for unsupported blocks
            throw new UnsupportedBlockException(
                "Block '$blockName' is not supported for compilation. " .
                "Register it in \PrestoWorld\Modules\ContextBuilder\BlockRegistry or add to supported blocks list."
            );
        }

        // Render inner blocks first
        $innerHtml = '';
        foreach ($block['innerBlocks'] as $innerBlock) {
            $innerHtml .= $this->renderParsedBlock($innerBlock, $data);
        }

        // Render this block
        $attributes = $block['attrs'] ?? [];
        return $blockInstance->renderHybrid($attributes, $innerHtml);
    }

    /**
     * Load layout từ flat file .html.
     *
     * Resolve order:
     *   1. STORAGE: /storage/contexts/{context-type}/layout.html (user đã edit)
     *   2. THEME:   /themes/{theme}/templates/{context-type}/layout.html (default)
     *
     * @return array<string, array<array<string, mixed>>>
     */
    public function loadLayout(ContextType $contextType): array
    {
        $path = $this->resolveLayoutPath($contextType);

        if ($path === null || !is_file($path)) {
            return [];
        }

        $json = file_get_contents($path);
        if ($json === false) {
            return [];
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return $decoded['regions'] ?? $decoded;
    }

    /**
     * Lưu layout đã chỉnh sửa ra flat file .html trong STORAGE.
     *
     * @param array<string, array<array<string, mixed>>> $layout
     */
    public function saveLayout(ContextType $contextType, array $layout): bool
    {
        $path = $this->getStorageLayoutPath($contextType);
        if ($path === null) {
            return false;
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $payload = json_encode(
            ['regions' => $layout],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $written = file_put_contents($path, $payload) !== false;
        if ($written) {
            \PrestoWorld\Core\Cache\CacheInvalidation::onContentChange('layout');
        }

        return $written;
    }

    /**
     * Resolve layout path: STORAGE (edited) → THEME (default).
     */
    protected function resolveLayoutPath(ContextType $contextType): ?string
    {
        // 1. STORAGE — user đã chỉnh sửa
        $storagePath = $this->getStorageLayoutPath($contextType);
        if ($storagePath !== null && is_file($storagePath)) {
            return $storagePath;
        }

        // 2. THEME — default template
        $themePath = $this->getThemeLayoutPath($contextType);
        if ($themePath !== null && is_file($themePath)) {
            return $themePath;
        }

        return null;
    }

    protected function getStorageLayoutPath(ContextType $contextType): ?string
    {
        $name = $contextType->getName();
        if ($name === '') {
            return null;
        }

        return $this->storageDir . '/' . $name . '/layout.html';
    }

    protected function getThemeLayoutPath(ContextType $contextType): ?string
    {
        $name = $contextType->getName();
        if ($name === '' || $this->themeDir === '') {
            return null;
        }

        return $this->themeDir . '/templates/' . $name . '/layout.html';
    }

    /**
     * Render template-canvas.php (parent) với các regions đã được render.
     *
     * Canvas resolve order: STORAGE → THEME → fallback.
     *
     * @param array<string, string> $regions
     */
    protected function renderCanvas(ContextType $contextType, array $data, array $regions): string
    {
        $canvasPath = $this->resolveCanvasPath($contextType);

        if ($canvasPath === null) {
            return $this->renderFallbackCanvas($contextType, $data, $regions);
        }

        ob_start();
        /** @psalm-suppress MixedArgument */
        include $canvasPath;
        return (string) ob_get_clean();
    }

    /**
     * Resolve canvas path: STORAGE → THEME → fallback.
     */
    protected function resolveCanvasPath(ContextType $contextType): ?string
    {
        $name = $contextType->getName();
        if ($name === '') {
            return null;
        }

        // 1. STORAGE — user đã chỉnh sửa canvas
        $storageCanvas = $this->storageDir . '/' . $name . '/template-canvas.php';
        if (is_file($storageCanvas)) {
            return $storageCanvas;
        }

        // 2. THEME — default canvas
        if ($this->themeDir !== '') {
            $themeCanvas = $this->themeDir . '/templates/' . $name . '/template-canvas.php';
            if (is_file($themeCanvas)) {
                return $themeCanvas;
            }
            // Fallback: theme root canvas
            $themeRootCanvas = $this->themeDir . '/templates/template-canvas.php';
            if (is_file($themeRootCanvas)) {
                return $themeRootCanvas;
            }
        }

        return null;
    }

    /**
     * Render tất cả regions từ layout.
     *
     * @param array<string, array<array<string, mixed>>> $layout
     * @param array<string, mixed> $data
     * @return array<string, string>
     * @throws UnsupportedBlockException
     */
    protected function renderRegions(ContextType $contextType, array $layout, array $data): array
    {
        $regions = [];
        $parentMode = $contextType->getRenderMode();

        foreach ($contextType->getRegions() as $key => $value) {
            // getRegions() có thể trả list tên region ['header',...] hoặc map [name => config].
            $regionName = is_string($key) ? $key : (string) $value;
            if ($regionName === '') {
                continue;
            }
            $regionBlocks = $layout[$regionName] ?? [];
            $regions[$regionName] = $this->renderRegion(
                $regionName,
                $regionBlocks,
                $data,
                $parentMode,
            );
        }

        return $regions;
    }

    /**
     * Render một region (ví dụ 'content', 'sidebar') — danh sách blocks.
     *
     * @param array<array<string, mixed>> $regionBlocks
     * @param array<string, mixed> $data
     * @throws UnsupportedBlockException
     */
    protected function renderRegion(string $regionName, array $regionBlocks, array $data, string $parentMode): string
    {
        $html = '';

        foreach ($regionBlocks as $blockConfig) {
            $blockName = $blockConfig['type'] ?? '';
            $attributes = $blockConfig['attributes'] ?? [];
            $innerContent = $blockConfig['content'] ?? '';
            $innerBlocks = $blockConfig['blocks'] ?? [];

            $block = $this->blocks->get($blockName);
            if ($block === null) {
                // Throw exception for unsupported blocks
                throw new UnsupportedBlockException(
                    "Block '$blockName' in region '$regionName' is not supported for compilation."
                );
            }

            // Hybrid render: SSR hoặc CSR tuỳ thuộc vào block settings
            $html .= $block->renderHybrid($attributes, $innerContent, $parentMode);

            // Inner blocks: nếu parent là CSR thì inner cũng CSR
            $effectiveMode = $parentMode === 'csr' ? 'csr' : $block->getRenderMode();
            foreach ($innerBlocks as $innerBlockConfig) {
                $innerBlock = $this->blocks->get($innerBlockConfig['type'] ?? '');
                if ($innerBlock === null) {
                    $innerTypeName = $innerBlockConfig['type'] ?? '';
                    throw new UnsupportedBlockException(
                        "Inner block '{$innerTypeName}' is not supported for compilation."
                    );
                }
                $html .= $innerBlock->renderHybrid(
                    $innerBlockConfig['attributes'] ?? [],
                    $innerBlockConfig['content'] ?? '',
                    $effectiveMode,
                );
            }
        }

        return $html;
    }

    /**
     * Resolve template path: absolute → STORAGE → THEME.
     *
     * Callers may pass either a relative template id (e.g. "home" /
     * "home.html") which is resolved against STORAGE and the THEME dir, or
     * an already-resolved absolute file path (e.g. produced by a
     * subsite-aware loader's own resolveTemplatePath()). Re-prepending the
     * storage/theme dirs onto an absolute path mangles it into a path that
     * never matches a file, so absolute paths are used as-is when they point
     * at an existing file.
     */
    protected function resolveTemplatePath(string $templatePath): ?string
    {
        // 0. Absolute path already resolved by the caller — use it directly
        // instead of re-prepending storage/theme dirs (which would mangle it).
        if (str_starts_with($templatePath, DIRECTORY_SEPARATOR)) {
            if (is_file($templatePath)) {
                return $templatePath;
            }

            if (is_file($templatePath . '.html')) {
                return $templatePath . '.html';
            }
        }

        $candidates = [];

        // 1. STORAGE
        $candidates[] = $this->storageDir . '/' . $templatePath;

        // 2. THEME
        if ($this->themeDir !== '') {
            $candidates[] = $this->themeDir . '/templates/' . $templatePath;
            $candidates[] = $this->themeDir . '/' . $templatePath;
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }

            if (is_file($path . '.html')) {
                return $path . '.html';
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $regions
     */
    protected function renderFallbackCanvas(ContextType $contextType, array $data, array $regions): string
    {
        $label = htmlspecialchars($contextType->getLabel(), ENT_QUOTES, 'UTF-8');
        $regionHtml = implode("\n", $regions);

        return sprintf(
            "<!DOCTYPE html>\n<html>\n<head><title>%s</title></head>\n<body>\n%s\n</body>\n</html>",
            $label,
            $regionHtml,
        );
    }

    /**
     * Get list of unsupported blocks encountered during rendering.
     *
     * @return array<string, bool>
     */
    public function getUnsupportedBlocks(): array
    {
        return $this->unsupportedBlocks;
    }
}