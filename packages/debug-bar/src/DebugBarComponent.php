<?php declare(strict_types=1);

namespace Concept\Components\DebugBar;

use Concept\Components\DebugBar\Providers\DebugBarServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;
use Concept\Extensions\PathManager\PathManager;
use DebugBar\DebugBar;
use ReflectionClass;

final class DebugBarComponent implements ComponentInterface
{
    private const string NAME = 'DebugBar';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'Debug toolbar for HTML responses (dev; php-debugbar).';
    private const string PUBLIC_PATH_KEY = 'public';
    private const string ASSETS_TARGET = 'components/debug-bar/dist';

    private string $packageDir = __DIR__ . '/..';

    public function __construct(
        private readonly PathManager $pathManager,
    ) {}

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
        return $this->packageDir . '/routes/debug-bar.php';
    }

    public function providers(): array
    {
        return [
            DebugBarServiceProvider::class,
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
            $this->packageDir . '/config/debug-bar.php',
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
        return [];
    }

    public function viewRouteNamespace(): array
    {
        return [];
    }

    public function assets(): array
    {
        $reflection = new ReflectionClass(DebugBar::class);
        $fileName = $reflection->getFileName();
        if ($fileName === false) {
            return [];
        }

        $source = dirname($fileName, 2) . '/resources/dist';
        $target = $this->pathManager->get(self::PUBLIC_PATH_KEY, self::ASSETS_TARGET);

        return [
            $source => $target,
        ];
    }
}
