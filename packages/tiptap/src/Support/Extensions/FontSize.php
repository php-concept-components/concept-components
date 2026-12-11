<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Support\Extensions;

use Tiptap\Core\Extension;
use Tiptap\Utils\InlineStyle;

/**
 * Mirrors @tiptap/extension-text-style FontSize for PHP HTML round-trips.
 */
final class FontSize extends Extension
{
    public static $name = 'fontSize';

    public function addOptions()
    {
        return [
            'types' => ['textStyle'],
        ];
    }

    public function addGlobalAttributes()
    {
        return [
            [
                'types' => $this->options['types'],
                'attributes' => [
                    'fontSize' => [
                        'default' => null,
                        'parseHTML' => function ($DOMNode) {
                            $attribute = InlineStyle::getAttribute($DOMNode, 'font-size');

                            if ($attribute === null) {
                                return null;
                            }

                            return $attribute;
                        },
                        'renderHTML' => function ($attributes) {
                            $fontSize = $attributes->fontSize ?? null;

                            if (! InlineStyle::isValidCSSStyleValue($fontSize)) {
                                return null;
                            }

                            return ['style' => "font-size: {$fontSize}"];
                        },
                    ],
                ],
            ],
        ];
    }
}
