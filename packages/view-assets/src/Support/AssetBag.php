<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Support;

/**
 * Per-request CSS / JS queues. Dedupe by URL within each queue; first wins.
 */
final class AssetBag
{
    /** @var array<string, AssetItem> */
    private array $css = [];

    /** @var array<string, AssetItem> */
    private array $jsHead = [];

    /** @var array<string, AssetItem> */
    private array $jsBody = [];

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addCss(string $url, array $attributes = []): void
    {
        $url = $this->normalizeUrl($url);
        if ($url === '' || isset($this->css[$url])) {
            return;
        }

        $this->css[$url] = new AssetItem($url, $attributes);
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addJsHead(string $url, array $attributes = []): void
    {
        $url = $this->normalizeUrl($url);
        if ($url === '' || isset($this->jsHead[$url])) {
            return;
        }

        $this->jsHead[$url] = new AssetItem($url, $attributes);
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public function addJsBody(string $url, array $attributes = []): void
    {
        $url = $this->normalizeUrl($url);
        if ($url === '' || isset($this->jsBody[$url])) {
            return;
        }

        $this->jsBody[$url] = new AssetItem($url, $attributes);
    }

    /** @return list<AssetItem> */
    public function css(): array
    {
        return array_values($this->css);
    }

    /** @return list<AssetItem> */
    public function jsHead(): array
    {
        return array_values($this->jsHead);
    }

    /** @return list<AssetItem> */
    public function jsBody(): array
    {
        return array_values($this->jsBody);
    }

    private function normalizeUrl(string $url): string
    {
        return trim($url);
    }
}
