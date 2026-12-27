<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Compiles a responsive style map into a CSS declaration string.
 *
 * Runs the property through a chain of StyleResolverInterface strategies.
 * Unknown properties are ignored, so data added by a newer editor version
 * never breaks rendering.
 */
final class StyleDeclarationCompiler
{
    /** @var list<StyleResolverInterface> */
    private array $resolvers;

    /**
     * @param list<StyleResolverInterface>|null $resolvers
     */
    public function __construct(?array $resolvers = null)
    {
        $this->resolvers = $resolvers ?? [
            new DirectPropertyResolver(),
            new BoxSpacingResolver(),
            new HiddenResolver(),
        ];
    }

    /**
     * @param array<string, mixed> $styles
     */
    public function compile(array $styles): string
    {
        $declarations = [];

        foreach ($styles as $property => $value) {
            if (!is_string($property) || $value === null || $value === '') {
                continue;
            }

            if (is_array($value) && !in_array($property, ['padding', 'margin'], true)) {
                continue;
            }

            foreach ($this->resolvers as $resolver) {
                $resolved = $resolver->resolve($property, $value);
                if ($resolved === null) {
                    continue;
                }

                foreach ($resolved as $declaration) {
                    $declarations[] = $declaration;
                }

                break;
            }
        }

        return $declarations === [] ? '' : implode('; ', $declarations) . ';';
    }
}
