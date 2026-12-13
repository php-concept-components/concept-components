<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Support\Extensions;

use Tiptap\Core\Extension;
use Tiptap\Utils\InlineStyle;

/**
 * Mirrors @tiptap/extension-text-style FontSize for PHP HTML round-trips.
 */
final class FontSize extends Extension
{
    /** @var string */
    public static $name = 'fontSize';

    /**
     * @return array{types: list<string>}
     */
    public function addOptions(): array
    {
        return [
            'types' => ['textStyle'],
        ];
    }

    /**
     * @return list<array{types: list<string>, attributes: array<string, mixed>}>
     */
    public function addGlobalAttributes(): array
    {
        $options = $this->addOptions();

        return [
            [
                'types' => $options['types'],
                'attributes' => [
                    'fontSize' => [
                        'default' => null,
                        'parseHTML' => static function ($DOMNode): ?string {
                            return InlineStyle::getAttribute($DOMNode, 'font-size');
                        },
                        'renderHTML' => static function (object $attributes): ?array {
                            $fontSize = $attributes->fontSize ?? null;

                            if (!is_string($fontSize) || !InlineStyle::isValidCSSStyleValue($fontSize)) {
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
