<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

/**
 * Builds &lt;img&gt; markup with optional srcset thumbs + lazy loading.
 */
final class ImageTagRenderer
{
    public function __construct(
        private readonly ThumbUrlBuilder $urls,
        private readonly bool $srcsetEnabled,
        private readonly bool $lazyDefault,
        private readonly string $defaultSizes,
    ) {}

    /**
     * @param array<string, mixed> $options
     */
    public function tag(string $src, array $options = []): string
    {
        $alt = isset($options['alt']) && is_scalar($options['alt']) ? (string) $options['alt'] : '';
        $class = isset($options['class']) && is_scalar($options['class']) ? (string) $options['class'] : '';
        $sizes = isset($options['sizes']) && is_string($options['sizes']) && $options['sizes'] !== ''
            ? $options['sizes']
            : $this->defaultSizes;
        $displayWidth = isset($options['width']) && is_int($options['width']) && $options['width'] > 0
            ? $options['width']
            : null;
        $displayHeight = isset($options['height']) && is_int($options['height']) && $options['height'] > 0
            ? $options['height']
            : null;
        $eager = ($options['eager'] ?? false) === true;
        $lazy = $eager ? false : (($options['lazy'] ?? $this->lazyDefault) === true);

        $attrs = [
            'src' => $src,
            'alt' => $alt,
        ];

        if ($class !== '') {
            $attrs['class'] = $class;
        }
        if ($displayWidth !== null) {
            $attrs['width'] = (string) $displayWidth;
        }
        if ($displayHeight !== null) {
            $attrs['height'] = (string) $displayHeight;
        }

        if ($this->srcsetEnabled) {
            $parsed = $this->urls->parsePublicSrc($src);
            if ($parsed !== null) {
                $candidates = [];
                foreach ($this->urls->widths() as $width) {
                    $candidates[] = $this->urls->thumbUrl($width, $parsed['storage'], $parsed['path'])
                        . ' ' . $width . 'w';
                }
                if ($candidates !== []) {
                    $fallbackWidth = $this->pickFallbackWidth($displayWidth);
                    $attrs['src'] = $this->urls->thumbUrl(
                        $fallbackWidth,
                        $parsed['storage'],
                        $parsed['path'],
                    );
                    $attrs['srcset'] = implode(', ', $candidates);
                    $attrs['sizes'] = $sizes;
                }
            }
        }

        if ($lazy) {
            $attrs['loading'] = 'lazy';
            $attrs['decoding'] = 'async';
        } elseif ($eager) {
            $attrs['fetchpriority'] = 'high';
            $attrs['decoding'] = 'async';
        }

        $extra = $options['attrs'] ?? null;
        if (is_array($extra)) {
            foreach ($extra as $key => $value) {
                if (!is_string($key) || $key === '' || $value === null || !is_scalar($value)) {
                    continue;
                }
                $attrs[$key] = (string) $value;
            }
        }

        $html = '<img';
        foreach ($attrs as $key => $value) {
            $html .= sprintf(' %s="%s"', $key, htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return $html . '>';
    }

    private function pickFallbackWidth(?int $displayWidth): int
    {
        $widths = $this->urls->widths();
        if ($displayWidth === null) {
            return $widths[intdiv(count($widths), 2)] ?? ($widths[0] ?? 640);
        }

        foreach ($widths as $width) {
            if ($width >= $displayWidth) {
                return $width;
            }
        }

        return $widths[array_key_last($widths)] ?? 640;
    }
}
