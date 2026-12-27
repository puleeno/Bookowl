<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Resolver for scalar style properties mapped 1:1 to a CSS declaration.
 */
final class DirectPropertyResolver implements StyleResolverInterface
{
    /**
     * Responsive style property → CSS property.
     *
     * Mirrors DIRECT_CSS_PROPS in gutenberg-remake editor-config.
     *
     * @var array<string, string>
     */
    public const PROPERTY_MAP = [
        'fontSize' => 'font-size',
        'lineHeight' => 'line-height',
        'fontWeight' => 'font-weight',
        'letterSpacing' => 'letter-spacing',
        'textAlign' => 'text-align',
        'textTransform' => 'text-transform',
        'color' => 'color',
        'backgroundColor' => 'background-color',
        'gap' => 'gap',
        'display' => 'display',
        'width' => 'width',
        'maxWidth' => 'max-width',
        'minHeight' => 'min-height',
        'flexDirection' => 'flex-direction',
        'flexWrap' => 'flex-wrap',
        'justifyContent' => 'justify-content',
        'alignItems' => 'align-items',
        'gridTemplateColumns' => 'grid-template-columns',
        'overflow' => 'overflow',
        'borderWidth' => 'border-width',
        'borderStyle' => 'border-style',
        'borderColor' => 'border-color',
        'borderRadius' => 'border-radius',
        'boxShadow' => 'box-shadow',
        'opacity' => 'opacity',
        'zIndex' => 'z-index',
        'order' => 'order',
        'objectFit' => 'object-fit',
    ];

    public function resolve(string $property, mixed $value): ?array
    {
        if (!isset(self::PROPERTY_MAP[$property])) {
            return null;
        }

        if (!is_scalar($value) || $value === '') {
            return null;
        }

        return [self::PROPERTY_MAP[$property] . ': ' . $value];
    }
}
