<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Accumulates responsive CSS rules for one render pass (Builder).
 *
 * Rules are bucketed by scope and emitted as a single stylesheet:
 * linked `all` rules first, then one @media block per breakpoint — matching
 * generateExportResponsiveCss() in gutenberg-remake.
 *
 * Blocks without responsive data add nothing, so the standard WordPress
 * output is unchanged.
 */
final class ResponsiveStyleSheet
{
    /** @var array<string, list<string>> */
    private array $rules = [];

    public function __construct(
        private readonly StyleDeclarationCompiler $compiler = new StyleDeclarationCompiler(),
    ) {
        $this->reset();
    }

    public function reset(): void
    {
        $this->rules = [];
        foreach (Breakpoints::EXPORT_ORDER as $scope) {
            $this->rules[$scope] = [];
        }
    }

    /**
     * Add the rules for one block. Returns false when the block has no
     * responsive data (nothing added).
     */
    public function addBlock(ResponsiveBlockData $block): bool
    {
        if (!$this->isResponsive($block)) {
            return false;
        }

        $class = $block->cssClass();
        $added = false;

        foreach (Breakpoints::EXPORT_ORDER as $scope) {
            if (!$block->hasBucket($scope)) {
                continue;
            }

            $declarations = $this->compiler->compile($block->bucket($scope));
            if ($declarations === '') {
                continue;
            }

            $this->rules[$scope][] = '.' . $class . ' { ' . $declarations . ' }';
            $added = true;

            if ($this->isMediaBlock($block->blockName)) {
                $objectFit = $block->bucket($scope)['objectFit'] ?? null;
                if (is_string($objectFit) && $objectFit !== '') {
                    $this->rules[$scope][] = '.' . $class . ' img, .' . $class . ' video { object-fit: '
                        . $objectFit . '; }';
                }
            }
        }

        return $added;
    }

    /**
     * Walk a parsed block tree (WP block arrays) and add every responsive block.
     *
     * @param array<int, mixed> $blocks parsed block arrays (or BlockInstance)
     */
    public function addParsedBlocks(array $blocks): void
    {
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }

            $name = is_string($block['blockName'] ?? null) ? $block['blockName'] : '';
            $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];

            if ($name !== '') {
                $this->addBlock(ResponsiveBlockData::fromAttributes($name, $attrs));
            }

            $inner = $block['innerBlocks'] ?? null;
            if (is_array($inner) && $inner !== []) {
                $this->addParsedBlocks($inner);
            }
        }
    }

    public function isEmpty(): bool
    {
        foreach ($this->rules as $rules) {
            if ($rules !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Emit the stylesheet and clear the accumulated rules.
     */
    public function flush(): string
    {
        $css = $this->toCss();
        $this->reset();

        return $css;
    }

    public function toCss(): string
    {
        $sections = [];

        foreach (Breakpoints::EXPORT_ORDER as $scope) {
            $rules = $this->rules[$scope] ?? [];
            if ($rules === []) {
                continue;
            }

            $body = implode("\n", $rules);
            $media = Breakpoints::mediaQuery($scope);
            $sections[] = $media === '' ? $body : '@media ' . $media . " {\n" . $body . "\n}";
        }

        return implode("\n\n", $sections);
    }

    private function isResponsive(ResponsiveBlockData $block): bool
    {
        // A usable rule needs the generated class; the editor always adds it
        // together with responsiveStyles. Without it the block is skipped and
        // renders exactly like a standard WordPress block.
        if ($block->cssClass() === '') {
            return false;
        }

        return $block->hasBucket(Breakpoints::ALL)
            || $block->hasBucket(Breakpoints::DESKTOP)
            || $block->hasBucket(Breakpoints::TABLET)
            || $block->hasBucket(Breakpoints::MOBILE)
            || $block->hasBucket(Breakpoints::ULTRAWIDE);
    }

    private function isMediaBlock(string $blockName): bool
    {
        return $blockName === 'core/image' || $blockName === 'core/cover';
    }
}
