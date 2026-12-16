<?php declare(strict_types=1);

namespace Concept\Components\Tags\Providers;

use Concept\Components\Tags\Extensions\TwigExtension;
use Concept\Components\Tags\Models\Tag;
use Concept\Components\Tags\Services\TagService;
use Concept\Components\Tags\Support\TagPalette;
use Concept\Core\Container\ContainerDependency;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Cocur\Slugify\SlugifyInterface;
use League\Container\ServiceProvider\AbstractServiceProvider;

final class TagsServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return in_array($id, [
            Tag::class,
            TagPalette::class,
            TagService::class,
            TwigExtension::class,
        ], true);
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(Tag::class, static fn (): Tag => new Tag())->setShared(true);

        $container->add(TagPalette::class, static function () use ($container): TagPalette {
            return new TagPalette(
                ContainerDependency::get($container, ConfigInterface::class),
            );
        })->setShared(true);

        $container->add(TagService::class, static function () use ($container): TagService {
            return new TagService(
                ContainerDependency::get($container, Tag::class),
                ContainerDependency::get($container, SlugifyInterface::class),
                ContainerDependency::get($container, TagPalette::class),
            );
        })->setShared(true);

        $container->add(TwigExtension::class, static function () use ($container): TwigExtension {
            return new TwigExtension(
                ContainerDependency::get($container, TagPalette::class),
            );
        })->setShared(true);
    }
}
