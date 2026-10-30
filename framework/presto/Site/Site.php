<?php

declare(strict_types=1);

namespace PrestoWorld\Site;

/**
 * Site — a tenant identity value object.
 *
 * The framework has no notion of "the current site"; BookPress resolves one
 * per request from its own RouteResolverInterface. This value object gives
 * that identity a typed, namespaced home so every layer that needs to scope
 * data (layouts, caches, context names) can ask for it without reaching into
 * BookPress internals.
 *
 * id = 0 is reserved for the global/primary site (the bookowl site itself).
 * BookPress subsites use their external subsite_id as the Site id.
 */
final class Site
{
    public const GLOBAL_ID = 0;

    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $businessId = '',
    ) {
    }

    public static function global(string $slug = 'bookowl'): self
    {
        return new self(self::GLOBAL_ID, $slug);
    }

    public function isGlobal(): bool
    {
        return $this->id === self::GLOBAL_ID;
    }

    public function isBookPress(): bool
    {
        return !$this->isGlobal();
    }

    /**
     * Namespace prefix used to isolate per-site data (context names, layout
     * files, cache keys). Global site uses an empty prefix; BookPress uses
     * bookpress_<siteId>_ so layouts never collide.
     */
    public function namespacePrefix(): string
    {
        if ($this->isGlobal()) {
            return '';
        }

        return 'bookpress_' . $this->id . '_';
    }
}