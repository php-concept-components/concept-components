<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Support;

final class AssetItem
{
    /**
     * @param array<string, scalar|null> $attributes
     */
    public function __construct(
        public readonly string $url,
        public readonly array $attributes = [],
    ) {}
}
