<?php declare(strict_types=1);

namespace Concept\Components\Finder;

use Concept\Components\Finder\Providers\FinderServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;
use Concept\Extensions\PathManager\PathManager;

final class FinderComponent implements ComponentInterface
{
    private const string NAME = 'Finder';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'VueFinder file manager (admin panel + REST API over Flysystem adapters).';
    private const string VIEW_NAMESPACE = 'finder';
    private const string PUBLIC_PATH_KEY = 'public';
    private const string ASSETS_TARGET = 'components/finder';

    private string $componentDir = __DIR__;
    private string $componentRootDir;

    public function __construct(
        private readonly PathManager $pathManager,
    ) {
        $this->componentRootDir = dirname($this->componentDir);
    }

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
            FinderServiceProvider::class,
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
            $this->componentDir . '/finder.php',
        ];
    }

    public function commands(): array
    {
        return [];
    }

    public function viewExtensions(): array
    {
        return [];
    }

    public function viewPaths(): array
    {
        return [
            self::VIEW_NAMESPACE => $this->componentRootDir . '/views',
        ];
    }

    public function viewRouteNamespace(): array
    {
        return [];
    }

    public function assets(): array
    {
        $target = $this->pathManager->get(self::PUBLIC_PATH_KEY, self::ASSETS_TARGET);

        return [
            $this->componentRootDir . '/assets/finder.css' => $target . '/finder.css',
            $this->componentRootDir . '/assets/finder.js' => $target . '/finder.js',
            $this->componentRootDir . '/assets/locales' => $target . '/locales',
        ];
    }
}
