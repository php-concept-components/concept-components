<?php declare(strict_types=1);

namespace Concept\Components\Tags\Support;

use Concept\Extensions\Config\Contracts\ConfigInterface;

final class TagPalette
{
    public function __construct(
        private readonly ConfigInterface $config,
    ) {}

    /**
     * @return array<string, array{bg: string, fg: string}>
     */
    public function all(): array
    {
        $palette = $this->config->get('tags.palette', []);
        if (!is_array($palette)) {
            return [];
        }

        $out = [];
        foreach ($palette as $key => $swatch) {
            if (!is_string($key) || $key === '' || !is_array($swatch)) {
                continue;
            }
            $bg = $swatch['bg'] ?? null;
            $fg = $swatch['fg'] ?? null;
            if (!is_string($bg) || $bg === '' || !is_string($fg) || $fg === '') {
                continue;
            }
            $out[$key] = ['bg' => $bg, 'fg' => $fg];
        }

        return $out;
    }

    /**
     * @return array{bg: string, fg: string}|null
     */
    public function swatch(mixed $key): ?array
    {
        if (!is_string($key) || $key === '') {
            return null;
        }

        return $this->all()[$key] ?? null;
    }

    public function isValidKey(string $key): bool
    {
        return isset($this->all()[$key]);
    }
}
