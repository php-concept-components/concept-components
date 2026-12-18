<?php declare(strict_types=1);

namespace Concept\Components\Categories\Providers;

use Concept\Components\Categories\Models\Category;
use Concept\Components\Categories\Services\CategoryService;
use Concept\Core\Container\ContainerDependency;
use Cocur\Slugify\SlugifyInterface;
use League\Container\ServiceProvider\AbstractServiceProvider;

final class CategoriesServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return in_array($id, [
            Category::class,
            CategoryService::class,
        ], true);
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(Category::class, static fn (): Category => new Category())->setShared(true);

        $container->add(CategoryService::class, static function () use ($container): CategoryService {
            return new CategoryService(
                ContainerDependency::get($container, Category::class),
                ContainerDependency::get($container, SlugifyInterface::class),
            );
        })->setShared(true);
    }
}
