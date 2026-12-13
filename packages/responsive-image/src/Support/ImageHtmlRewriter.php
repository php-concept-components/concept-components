<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

use DOMDocument;
use DOMElement;

/**
 * Rewrites &lt;img src="/media/…"&gt; to srcset thumbs + loading=lazy when enabled.
 */
final class ImageHtmlRewriter
{
    public function __construct(
        private readonly ThumbUrlBuilder $urls,
        private readonly bool $enabled,
        private readonly bool $lazy,
        private readonly string $defaultSizes,
    ) {}

    public function rewrite(string $html): string
    {
        if (!$this->enabled || $html === '' || !str_contains($html, '<img')) {
            return $html;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="UTF-8"><div id="concept-image-root">' . $html . '</div>';
        $document->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('concept-image-root');
        if (!$root instanceof DOMElement) {
            return $html;
        }

        /** @var list<DOMElement> $nodes */
        $nodes = [];
        foreach ($root->getElementsByTagName('img') as $image) {
            $nodes[] = $image;
        }

        foreach ($nodes as $img) {
            $this->rewriteImage($img);
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    private function rewriteImage(DOMElement $img): void
    {
        $src = $img->getAttribute('src');
        if ($src === '' || $img->hasAttribute('srcset')) {
            return;
        }

        $parsed = $this->urls->parsePublicSrc($src);
        if ($parsed === null) {
            return;
        }

        $candidates = [];
        foreach ($this->urls->widths() as $width) {
            $candidates[] = $this->urls->thumbUrl($width, $parsed['storage'], $parsed['path'])
                . ' ' . $width . 'w';
        }
        if ($candidates === []) {
            return;
        }

        $fallbackWidth = $this->pickFallbackWidth($img);
        $fallback = $this->urls->thumbUrl($fallbackWidth, $parsed['storage'], $parsed['path']);

        $img->setAttribute('src', $fallback);
        $img->setAttribute('srcset', implode(', ', $candidates));

        if (!$img->hasAttribute('sizes')) {
            $displayWidth = $this->displayWidth($img);
            $img->setAttribute(
                'sizes',
                $displayWidth !== null ? $displayWidth . 'px' : $this->defaultSizes,
            );
        }

        if ($this->lazy && !$img->hasAttribute('loading') && !$img->hasAttribute('data-eager')) {
            $img->setAttribute('loading', 'lazy');
            if (!$img->hasAttribute('decoding')) {
                $img->setAttribute('decoding', 'async');
            }
        }
    }

    private function pickFallbackWidth(DOMElement $img): int
    {
        $widths = $this->urls->widths();
        $display = $this->displayWidth($img);
        if ($display === null) {
            return $widths[intdiv(count($widths), 2)] ?? ($widths[0] ?? 640);
        }

        foreach ($widths as $width) {
            if ($width >= $display) {
                return $width;
            }
        }

        return $widths[array_key_last($widths)] ?? 640;
    }

    private function displayWidth(DOMElement $img): ?int
    {
        $widthAttr = $img->getAttribute('width');
        if ($widthAttr !== '' && ctype_digit($widthAttr)) {
            return (int) $widthAttr;
        }

        $style = $img->getAttribute('style');
        if ($style !== '' && preg_match('/(?:^|;)\s*width\s*:\s*(\d+)px/i', $style, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }
}
