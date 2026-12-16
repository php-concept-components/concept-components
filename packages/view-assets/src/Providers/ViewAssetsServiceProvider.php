<?php declare(strict_types=1);

namespace Concept\Components\ViewAssets\Providers;

use Concept\Components\ViewAssets\Extensions\TwigExtension;
use Concept\Components\ViewAssets\Support\AssetBagRegistry;
use Concept\Components\ViewAssets\Support\AssetHtmlRenderer;
use Concept\Core\Container\ContainerDependency;
use Concept\Core\Http\Contracts\RequestContextInterface;
use League\Container\ServiceProvider\AbstractServiceProvider;

final class ViewAssetsServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return in_array($id, [
            AssetBagRegistry::class,
            AssetHtmlRenderer::class,
            TwigExtension::class,
        ], true);
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(AssetBagRegistry::class, static function () use ($container): AssetBagRegistry {
            return new AssetBagRegistry(
                ContainerDependency::get($container, RequestContextInterface::class),
            );
        })->setShared(true);

        $container->add(AssetHtmlRenderer::class, static fn (): AssetHtmlRenderer => new AssetHtmlRenderer())
            ->setShared(true);

        $container->add(TwigExtension::class, static function () use ($container): TwigExtension {
            return new TwigExtension(
                ContainerDependency::get($container, AssetBagRegistry::class),
                ContainerDependency::get($container, AssetHtmlRenderer::class),
            );
        })->setShared(true);
    }
}
