<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

/**
 * Builds public thumb URLs: /thumbs/{width}/{storage}/{path}
 */
final class ThumbUrlBuilder
{
    /**
     * @param list<int> $widths
     * @param array<string, string> $publicMap URL prefix → storage name
     */
    public function __construct(
        private readonly array $widths,
        private readonly string $urlPrefix,
        private readonly array $publicMap,
    ) {}

    /**
     * @return list<int>
     */
    public function widths(): array
    {
        return $this->widths;
    }

    public function urlPrefix(): string
    {
        return $this->urlPrefix;
    }

    /**
     * @return array{storage: string, path: string}|null
     */
    public function parsePublicSrc(string $src): ?array
    {
        $path = parse_url($src, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return null;
        }

        foreach ($this->publicMap as $prefix => $storage) {
            $prefix = $this->normalizePrefix($prefix);
            if (!str_starts_with($path, $prefix)) {
                continue;
            }
            $relative = ltrim(substr($path, strlen($prefix)), '/');
            if ($relative === '' || str_contains($relative, '..')) {
                return null;
            }

            return [
                'storage' => $storage,
                'path' => $relative,
            ];
        }

        return null;
    }

    public function thumbUrl(int $width, string $storage, string $path): string
    {
        $segments = array_map(
            static fn (string $segment): string => rawurlencode($segment),
            explode('/', $path),
        );

        return rtrim($this->urlPrefix, '/')
            . '/' . $width
            . '/' . rawurlencode($storage)
            . '/' . implode('/', $segments);
    }

    public function thumbUrlForPublicSrc(int $width, string $src): ?string
    {
        $parsed = $this->parsePublicSrc($src);
        if ($parsed === null) {
            return null;
        }

        return $this->thumbUrl($width, $parsed['storage'], $parsed['path']);
    }

    private function normalizePrefix(string $prefix): string
    {
        if ($prefix === '') {
            return '/';
        }
        if (!str_starts_with($prefix, '/')) {
            $prefix = '/' . $prefix;
        }
        if (!str_ends_with($prefix, '/')) {
            $prefix .= '/';
        }

        return $prefix;
    }
}
