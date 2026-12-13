<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Support;

use RuntimeException;

/**
 * Scale-down (never upscale) with PHP GD. Preserves JPEG/PNG/GIF/WebP when possible.
 */
final class GdImageResizer
{
    public function __construct(
        private readonly int $quality = 82,
    ) {}

    /**
     * @return array{bytes: string, mime: string}
     */
    public function resizeToMaxWidth(string $binary, int $maxWidth): array
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('PHP GD extension is required for image thumbs.');
        }
        if ($maxWidth < 1) {
            throw new RuntimeException('Invalid thumb width.');
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            throw new RuntimeException('Unsupported or corrupt image.');
        }

        try {
            $srcW = imagesx($image);
            $srcH = imagesy($image);

            $targetW = min($maxWidth, $srcW);
            $targetH = (int) max(1, (int) round($srcH * ($targetW / $srcW)));

            if ($targetW === $srcW && $targetH === $srcH) {
                $mime = $this->detectMime($binary);

                return ['bytes' => $binary, 'mime' => $mime];
            }

            $canvas = imagecreatetruecolor($targetW, $targetH);
            if ($canvas === false) {
                throw new RuntimeException('Could not allocate thumb canvas.');
            }

            try {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                if ($transparent !== false) {
                    imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
                }

                if (!imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH)) {
                    throw new RuntimeException('Image resample failed.');
                }

                $mime = $this->detectMime($binary);

                return [
                    'bytes' => $this->encode($canvas, $mime),
                    'mime' => $mime,
                ];
            } finally {
                imagedestroy($canvas);
            }
        } finally {
            imagedestroy($image);
        }
    }

    private function detectMime(string $binary): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($binary);
            if (is_string($detected) && str_starts_with($detected, 'image/')) {
                return $detected;
            }
        }

        return 'image/jpeg';
    }

    /**
     * @param \GdImage $image
     */
    private function encode(\GdImage $image, string $mime): string
    {
        ob_start();
        $ok = match ($mime) {
            'image/png' => imagepng($image, null, 6),
            'image/gif' => imagegif($image),
            'image/webp' => function_exists('imagewebp')
                ? imagewebp($image, null, $this->quality)
                : imagejpeg($image, null, $this->quality),
            default => imagejpeg($image, null, $this->quality),
        };
        $bytes = ob_get_clean();

        if ($ok === false || !is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Could not encode thumb image.');
        }

        if ($mime === 'image/webp' && !function_exists('imagewebp')) {
            return $bytes;
        }

        return $bytes;
    }
}
