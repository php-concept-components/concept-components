<?php declare(strict_types=1);

namespace Concept\Components\Tags\Extensions;

use Concept\Components\Tags\Support\TagPalette;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly TagPalette $palette,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('tag_swatch', [$this->palette, 'swatch']),
        ];
    }
}
