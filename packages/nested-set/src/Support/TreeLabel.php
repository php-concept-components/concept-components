<?php declare(strict_types=1);

namespace Concept\Components\NestedSet\Support;

/** Display helpers for nested-set trees (selects, admin tables). */
final class TreeLabel
{
    public static function indented(string $label, int $depth, string $pad = '— '): string
    {
        if ($depth <= 0) {
            return $label;
        }

        return str_repeat($pad, $depth) . $label;
    }

    /**
     * Label for &lt;select&gt; options: tree-like prefixes.
     * Example depth 2: "│  └─ Child"
     */
    public static function forSelect(string $label, int $depth): string
    {
        if ($depth <= 0) {
            return $label;
        }

        $prefix = '';
        for ($i = 1; $i < $depth; ++$i) {
            $prefix .= '│  ';
        }

        return $prefix . '└─ ' . $label;
    }
}
