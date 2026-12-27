<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Value object for the responsive data emitted by the responsive editor.
 *
 * The editor (gutenberg-remake) adds two block attributes:
 *
 *   - `responsiveStyles` — object keyed by scope:
 *       `all`, `mobile`, `tablet`, `desktop`, `ultrawide` (style maps)
 *       plus `unlinked` ({ propName: true }) marking per-breakpoint fields.
 *   - `responsiveClass` — the generated `gb-r-xxxxxxxx` class name that the
 *     generated CSS rules target.
 *
 * When a block has no responsive data the object reports `hasData() === false`
 * and the renderer falls back to the standard WordPress rendering path.
 */
final class ResponsiveBlockData
{
    /**
     * @param array<string, mixed> $styles
     */
    private function __construct(
        public readonly string $blockName,
        private readonly array $styles,
        private readonly string $class,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes block attributes (parsed)
     */
    public static function fromAttributes(string $blockName, array $attributes): self
    {
        $styles = $attributes['responsiveStyles'] ?? null;
        $styles = is_array($styles) ? $styles : [];

        $class = $attributes['responsiveClass'] ?? '';
        $class = is_string($class) ? trim($class) : '';

        if ($class === '' && $styles !== []) {
            $class = self::classFromClassName($attributes['className'] ?? '');
        }

        return new self($blockName, $styles, $class);
    }

    /**
     * Blocks saved by hand (or by the old editor) may only carry the
     * generated class inside `className` instead of `responsiveClass`.
     */
    private static function classFromClassName(mixed $className): string
    {
        if (!is_string($className) || $className === '') {
            return '';
        }

        foreach (preg_split('/\s+/', trim($className)) ?: [] as $token) {
            if (preg_match('/^gb-r-[a-z0-9]+$/i', $token) === 1) {
                return $token;
            }
        }

        return '';
    }

    public function hasData(): bool
    {
        return $this->class !== '' && $this->styles !== [];
    }

    public function cssClass(): string
    {
        return $this->class;
    }

    /**
     * @return array<string, mixed>
     */
    public function styles(): array
    {
        return $this->styles;
    }

    /**
     * @return array<string, mixed>
     */
    public function bucket(string $scope): array
    {
        $bucket = $this->styles[$scope] ?? null;

        return is_array($bucket) ? $bucket : [];
    }

    public function hasBucket(string $scope): bool
    {
        foreach ($this->bucket($scope) as $value) {
            if (self::isValueFilled($value)) {
                return true;
            }
        }

        return false;
    }

    public function isUnlinked(string $property): bool
    {
        $unlinked = $this->styles['unlinked'] ?? null;
        if (is_array($unlinked) && !empty($unlinked[$property])) {
            return true;
        }

        foreach (Breakpoints::SCOPES as $scope) {
            if (self::isValueFilled($this->bucket($scope)[$property] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the effective value of a property for a breakpoint, honouring
     * linked (`all`) values and the per-breakpoint cascade.
     */
    public function resolve(string $breakpoint, string $property): mixed
    {
        if (!$this->isUnlinked($property)) {
            $value = $this->bucket(Breakpoints::ALL)[$property] ?? null;

            return self::isValueFilled($value) ? $value : null;
        }

        foreach (Breakpoints::CASCADE[$breakpoint] ?? [Breakpoints::DESKTOP] as $source) {
            $value = $this->bucket($source)[$property] ?? null;
            if (self::isValueFilled($value)) {
                return $value;
            }
        }

        return null;
    }

    public static function isValueFilled(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (is_array($value)) {
            foreach ($value as $nested) {
                if ($nested !== null && $nested !== '') {
                    return true;
                }
            }

            return false;
        }

        return true;
    }
}
