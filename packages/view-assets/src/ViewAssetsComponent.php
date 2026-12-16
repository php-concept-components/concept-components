<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets;

use Concept\Components\ViewAssets\Extensions\TwigExtension;
use Concept\Components\ViewAssets\Providers\ViewAssetsServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;

final class ViewAssetsComponent implements ComponentInterface
{
    private const string NAME = 'ViewAssets';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'Request-scoped HTML asset bag (CSS / JS head / JS body) with Twig helpers.';

    public function name(): string
    {
        return self::NAME;
    }

    public function version(): string
    {
        return self::VERSION;
    }

    public function description(): string
    {
        return self::DESCRIPTION;
    }

    public function routes(): ?string
    {
        return null;
    }

    public function providers(): array
    {
        return [
            ViewAssetsServiceProvider::class,
        ];
    }

    public function seeders(): array
    {
        return [];
    }

    public function migrationPaths(): array
    {
        return [];
    }

    public function configPaths(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [];
    }

    public function viewExtensions(): array
    {
        return [
            TwigExtension::class,
        ];
    }

    public function viewPaths(): array
    {
        return [];
    }

    public function viewRouteNamespace(): array
    {
        return [];
    }

    public function assets(): array
    {
        return [];
    }
}
