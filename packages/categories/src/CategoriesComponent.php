<?php declare(strict_types=1);

namespace Concept\Components\Categories;

use Concept\Components\Categories\Providers\CategoriesServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;

final class CategoriesComponent implements ComponentInterface
{
    private const string NAME = 'Categories';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'Nested-set categories (Eloquent + admin content views).';
    private const string VIEW_NAMESPACE = 'categories';

    private string $componentDir = __DIR__;
    private string $componentRootDir;

    public function __construct()
    {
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
            CategoriesServiceProvider::class,
        ];
    }

    public function seeders(): array
    {
        return [];
    }

    public function migrationPaths(): array
    {
        return [
            $this->componentDir . '/Database/Migrations',
        ];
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
        return [];
    }
}
