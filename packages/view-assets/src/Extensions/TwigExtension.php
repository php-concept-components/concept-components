<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Extensions;

use Concept\Components\ViewAssets\Support\AssetBagRegistry;
use Concept\Components\ViewAssets\Support\AssetHtmlRenderer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly AssetBagRegistry $bags,
        private readonly AssetHtmlRenderer $renderer,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('asset_css', [$this, 'addCss']),
            new TwigFunction('asset_js_head', [$this, 'addJsHead']),
            new TwigFunction('asset_js_body', [$this, 'addJsBody']),
            new TwigFunction('assets_css', [$this, 'renderCss'], ['is_safe' => ['html']]),
            new TwigFunction('assets_js_head', [$this, 'renderJsHead'], ['is_safe' => ['html']]),
            new TwigFunction('assets_js_body', [$this, 'renderJsBody'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addCss(string $url, array $attributes = []): void
    {
        $this->bags->current()->addCss($url, $attributes);
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addJsHead(string $url, array $attributes = []): void
    {
        $this->bags->current()->addJsHead($url, $attributes);
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addJsBody(string $url, array $attributes = []): void
    {
        $this->bags->current()->addJsBody($url, $attributes);
    }

    public function renderCss(): string
    {
        return $this->renderer->css($this->bags->current());
    }

    public function renderJsHead(): string
    {
        return $this->renderer->jsHead($this->bags->current());
    }

    public function renderJsBody(): string
    {
        return $this->renderer->jsBody($this->bags->current());
    }
}
