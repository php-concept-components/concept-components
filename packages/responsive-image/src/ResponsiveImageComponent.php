<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage;

use Concept\Components\ResponsiveImage\Extensions\TwigExtension;
use Concept\Components\ResponsiveImage\Providers\ResponsiveImageServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;

final class ResponsiveImageComponent implements ComponentInterface
{
    private const string NAME = 'ResponsiveImage';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'On-demand image thumbs (/thumbs/{w}/…) and HTML srcset rewriter.';

    private string $componentDir = __DIR__;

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

    public function routes(): string
    {
        return $this->componentDir . '/routes.php';
    }

    public function providers(): array
    {
        return [
            ResponsiveImageServiceProvider::class,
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
        return [
            $this->componentDir . '/responsive-image.php',
        ];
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
