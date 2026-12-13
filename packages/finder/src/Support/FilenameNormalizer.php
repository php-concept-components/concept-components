<?php declare(strict_types=1);

namespace Concept\Components\Finder\Support;

/**
 * Sanitizes upload / create / rename basenames for safe public URLs.
 * Keeps Unicode letters (incl. Cyrillic); strips path junk and whitespace noise.
 */
final class FilenameNormalizer
{
    /** Characters unsafe in URLs / VueFinder / path segments. */
    private const string STRIP_PATTERN = '/[\\\\\\/?%*:|"<>#&=\\x00-\\x1F\\x7F]+/u';

    public function normalize(string $filename): string
    {
        $filename = str_replace("\0", '', $filename);
        $filename = basename(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $filename));

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $stem = pathinfo($filename, PATHINFO_FILENAME);

        $stem = preg_replace('/\s+/u', '-', $stem) ?? $stem;
        $stem = preg_replace(self::STRIP_PATTERN, '', $stem) ?? $stem;
        $stem = preg_replace('/-+/u', '-', $stem) ?? $stem;
        $stem = trim($stem, '.-');

        if ($stem === '') {
            $stem = 'file';
        }

        if ($extension === '') {
            return $stem;
        }

        $extension = preg_replace('/[^a-z0-9]+/i', '', $extension) ?? '';
        if ($extension === '') {
            return $stem;
        }

        return $stem . '.' . strtolower($extension);
    }

    /**
     * @param callable(string): bool $exists Receives candidate basename only
     */
    public function unique(string $filename, callable $exists): string
    {
        $normalized = $this->normalize($filename);
        if (!$exists($normalized)) {
            return $normalized;
        }

        $extension = pathinfo($normalized, PATHINFO_EXTENSION);
        $stem = pathinfo($normalized, PATHINFO_FILENAME);

        for ($i = 1; $i < 1000; $i++) {
            $candidate = $extension === ''
                ? sprintf('%s-%d', $stem, $i)
                : sprintf('%s-%d.%s', $stem, $i, $extension);
            if (!$exists($candidate)) {
                return $candidate;
            }
        }

        $suffix = bin2hex(random_bytes(4));

        return $extension === ''
            ? sprintf('%s-%s', $stem, $suffix)
            : sprintf('%s-%s.%s', $stem, $suffix, $extension);
    }
}
