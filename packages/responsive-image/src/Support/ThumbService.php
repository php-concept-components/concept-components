<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use Concept\Extensions\PathManager\PathManager;
use InvalidArgumentException;
use RuntimeException;

/**
 * On-demand thumb: read original from Flysystem, resize, cache under public/thumbs.
 */
final class ThumbService
{
    private const string PUBLIC_ROOT = 'public';

    /**
     * @param list<int> $widths
     */
    public function __construct(
        private readonly FilesystemRegistry $filesystems,
        private readonly PathManager $paths,
        private readonly GdImageResizer $resizer,
        private readonly array $widths,
        private readonly string $cacheDir,
        private readonly bool $enabled,
    ) {}

    public function enabled(): bool
    {
        return $this->enabled;
    }

    /**
     * @return array{bytes: string, mime: string, path: string}
     */
    public function ensure(int $width, string $storage, string $path): array
    {
        if (!$this->enabled) {
            throw new RuntimeException('Image thumbs are disabled.');
        }
        if (!in_array($width, $this->widths, true)) {
            throw new InvalidArgumentException(sprintf('Thumb width %d is not allowed.', $width));
        }
        if (!$this->filesystems->has($storage)) {
            throw new InvalidArgumentException(sprintf('Unknown storage "%s".', $storage));
        }
        $path = $this->assertSafeRelativePath($path);

        $cacheRelative = trim($this->cacheDir, '/') . '/' . $width . '/' . $storage . '/' . $path;
        $cacheAbsolute = $this->paths->get(self::PUBLIC_ROOT, $cacheRelative);

        if (is_file($cacheAbsolute)) {
            $bytes = file_get_contents($cacheAbsolute);
            if ($bytes === false) {
                throw new RuntimeException('Could not read cached thumb.');
            }

            return [
                'bytes' => $bytes,
                'mime' => $this->mimeFromPath($cacheAbsolute),
                'path' => $cacheAbsolute,
            ];
        }

        $operator = $this->filesystems->get($storage);
        if (!$operator->fileExists($path)) {
            throw new InvalidArgumentException('Original image not found.');
        }

        $original = $operator->read($path);
        $resized = $this->resizer->resizeToMaxWidth($original, $width);

        $dir = dirname($cacheAbsolute);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create thumb cache directory.');
        }

        if (file_put_contents($cacheAbsolute, $resized['bytes']) === false) {
            throw new RuntimeException('Could not write thumb cache.');
        }

        return [
            'bytes' => $resized['bytes'],
            'mime' => $resized['mime'],
            'path' => $cacheAbsolute,
        ];
    }

    private function assertSafeRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
            throw new InvalidArgumentException('Invalid image path.');
        }

        return $path;
    }

    private function mimeFromPath(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };
    }
}
