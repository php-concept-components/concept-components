<?php declare(strict_types=1);

namespace Concept\Components\Finder\Support;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Server-side upload / save limits for Finder.
 *
 * Config:
 * - finder.max_upload_bytes — max payload size (0 = unlimited)
 * - finder.allowed_mimes — allow-list; empty = any MIME.
 *   Entries ending with `/` match a type prefix (`image/` → image/png).
 */
final class UploadPolicy
{
    /**
     * @param list<string> $allowedMimes
     */
    public function __construct(
        private readonly int $maxBytes,
        private readonly array $allowedMimes,
    ) {}

    public function maxBytes(): int
    {
        return $this->maxBytes;
    }

    /**
     * @return list<string>
     */
    public function allowedMimes(): array
    {
        return $this->allowedMimes;
    }

    /**
     * Uppy `allowedFileTypes` (prefix `image/` → `image/*`).
     *
     * @return list<string>
     */
    public function uppyAllowedFileTypes(): array
    {
        $types = [];
        foreach ($this->allowedMimes as $rule) {
            $rule = strtolower(trim($rule));
            if ($rule === '') {
                continue;
            }
            if (str_ends_with($rule, '/')) {
                $types[] = rtrim($rule, '/') . '/*';
                continue;
            }
            $types[] = $rule;
        }

        return array_values(array_unique($types));
    }

    public function assertUploadedFile(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new InvalidArgumentException($file->getErrorMessage() ?: 'Upload failed.');
        }

        $size = $file->getSize();
        if ($size === false) {
            throw new InvalidArgumentException('Could not determine upload size.');
        }
        $this->assertSize((int) $size);

        $this->assertMime($this->detectUploadedFileMime($file));
    }

    public function assertBinaryContent(string $content, ?string $pathHint = null): void
    {
        $this->assertSize(strlen($content));

        $mime = $this->detectMime($content, $pathHint);
        $this->assertMime($mime);
    }

    public function assertSize(int $bytes): void
    {
        if ($this->maxBytes > 0 && $bytes > $this->maxBytes) {
            throw new InvalidArgumentException(sprintf(
                'File exceeds maximum size of %s (got %s).',
                $this->formatBytes($this->maxBytes),
                $this->formatBytes($bytes),
            ));
        }
    }

    public function assertMime(string $mime): void
    {
        if ($this->allowedMimes === []) {
            return;
        }

        $mime = strtolower(trim($mime));
        if ($mime === '') {
            $mime = 'application/octet-stream';
        }

        foreach ($this->allowedMimes as $rule) {
            $rule = strtolower(trim($rule));
            if ($rule === '') {
                continue;
            }
            if (str_ends_with($rule, '/')) {
                if (str_starts_with($mime, $rule)) {
                    return;
                }
                continue;
            }
            if ($mime === $rule) {
                return;
            }
        }

        throw new InvalidArgumentException(sprintf(
            'MIME type "%s" is not allowed.',
            $mime,
        ));
    }

    public function isMimeAllowed(string $mime): bool
    {
        try {
            $this->assertMime($mime);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    private function detectUploadedFileMime(UploadedFile $file): string
    {
        // Avoid UploadedFile::getMimeType() — it requires symfony/mime.
        $path = $file->getRealPath();
        if (is_string($path) && $path !== '' && class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        $client = $file->getClientMimeType();
        if ($client !== '') {
            return $client;
        }

        return $this->mimeFromExtension($file->getClientOriginalName())
            ?? 'application/octet-stream';
    }

    private function detectMime(string $content, ?string $pathHint): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($content);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        return $this->mimeFromExtension($pathHint) ?? 'application/octet-stream';
    }

    private function mimeFromExtension(?string $pathHint): ?string
    {
        if ($pathHint === null || $pathHint === '') {
            return null;
        }

        $ext = strtolower(pathinfo($pathHint, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'csv' => 'text/csv',
            'zip' => 'application/zip',
            default => null,
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KiB';
        }

        return round($bytes / (1024 * 1024), 1) . ' MiB';
    }
}
