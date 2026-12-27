<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Strategy for turning one responsive style property into CSS declarations.
 *
 * Resolvers are chained (Chain of Responsibility); the first resolver that
 * accepts a property produces its declarations. Returning `null` passes the
 * property to the next resolver in the chain.
 */
interface StyleResolverInterface
{
    /**
     * @return list<string>|null CSS declarations without trailing semicolon,
     *                          or null when this resolver does not handle the property
     */
    public function resolve(string $property, mixed $value): ?array;
}
