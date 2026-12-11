<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Extensions;

use Concept\Components\TipTap\Support\ContentConverter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly ContentConverter $converter,
    ) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('tiptap_html', [$this->converter, 'toHtml'], ['is_safe' => ['html']]),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('tiptap_html', [$this->converter, 'toHtml'], ['is_safe' => ['html']]),
        ];
    }
}
