<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Extensions;

use Concept\Components\ResponsiveImage\Support\ImageTagRenderer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly ImageTagRenderer $tags,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('image_tag', [$this->tags, 'tag'], ['is_safe' => ['html']]),
        ];
    }
}
