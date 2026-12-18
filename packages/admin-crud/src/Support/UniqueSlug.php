<?php declare(strict_types=1);

namespace Concept\Components\AdminCrud\Support;

/**
 * Allocate base / base-1 / base-2 … from a single candidate list (no N+1 EXISTS).
 */
final class UniqueSlug
{
    /**
     * @param list<string|mixed> $candidates Slugs matching exact $base or "$base-%" (non-numeric suffixes ignored)
     */
    public static function allocate(string $base, array $candidates): string
    {
        $taken = [];
        $prefix = $base . '-';

        foreach ($candidates as $slug) {
            if (!is_string($slug) || $slug === '') {
                continue;
            }
            if ($slug === $base) {
                $taken[$base] = true;
                continue;
            }
            if (!str_starts_with($slug, $prefix)) {
                continue;
            }
            $suffix = substr($slug, strlen($prefix));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $taken[$slug] = true;
            }
        }

        if (!isset($taken[$base])) {
            return $base;
        }

        $i = 1;
        while (isset($taken[$base . '-' . $i])) {
            ++$i;
        }

        return $base . '-' . $i;
    }

    /** LIKE pattern for "$base-%" with %/_ escaped. */
    public static function likeSuffixPattern(string $base): string
    {
        return addcslashes($base, '%_\\') . '-%';
    }
}
