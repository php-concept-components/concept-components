<?php declare(strict_types=1);

namespace Concept\Components\ResponsiveImage\Providers;

use Concept\Components\ResponsiveImage\Extensions\TwigExtension;
use Concept\Components\ResponsiveImage\Http\ThumbController;
use Concept\Components\ResponsiveImage\Support\GdImageResizer;
use Concept\Components\ResponsiveImage\Support\ResponsiveImageConfigKey;
use Concept\Components\ResponsiveImage\Support\ImageHtmlRewriter;
use Concept\Components\ResponsiveImage\Support\ImageTagRenderer;
use Concept\Components\ResponsiveImage\Support\ThumbService;
use Concept\Components\ResponsiveImage\Support\ThumbUrlBuilder;
use Concept\Core\Container\ContainerDependency;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use Concept\Extensions\Http\Contracts\ResponseFactoryInterface;
use Concept\Extensions\PathManager\PathManager;
use League\Container\ServiceProvider\AbstractServiceProvider;

final class ResponsiveImageServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return in_array($id, [
            ThumbUrlBuilder::class,
            GdImageResizer::class,
            ThumbService::class,
            ImageHtmlRewriter::class,
            ImageTagRenderer::class,
            TwigExtension::class,
            ThumbController::class,
        ], true);
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(ThumbUrlBuilder::class, static function () use ($container): ThumbUrlBuilder {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new ThumbUrlBuilder(
                self::widths($config),
                $config->getString(ResponsiveImageConfigKey::THUMBS_URL_PREFIX, '/thumbs'),
                self::publicMap($config),
            );
        })->setShared(true);

        $container->add(GdImageResizer::class, static function () use ($container): GdImageResizer {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new GdImageResizer(
                $config->getInt(ResponsiveImageConfigKey::THUMBS_QUALITY, 82),
            );
        })->setShared(true);

        $container->add(ThumbService::class, static function () use ($container): ThumbService {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new ThumbService(
                ContainerDependency::get($container, FilesystemRegistry::class),
                ContainerDependency::get($container, PathManager::class),
                ContainerDependency::get($container, GdImageResizer::class),
                self::widths($config),
                $config->getString(ResponsiveImageConfigKey::THUMBS_CACHE_DIR, 'thumbs'),
                $config->getBool(ResponsiveImageConfigKey::THUMBS_ENABLED, true),
            );
        })->setShared(true);

        $container->add(ImageHtmlRewriter::class, static function () use ($container): ImageHtmlRewriter {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new ImageHtmlRewriter(
                ContainerDependency::get($container, ThumbUrlBuilder::class),
                $config->getBool(ResponsiveImageConfigKey::SRCSET_ENABLED, true),
                $config->getBool(ResponsiveImageConfigKey::SRCSET_LAZY, true),
                $config->getString(
                    ResponsiveImageConfigKey::SRCSET_DEFAULT_SIZES,
                    '(max-width: 768px) 100vw, 640px',
                ),
            );
        })->setShared(true);

        $container->add(ImageTagRenderer::class, static function () use ($container): ImageTagRenderer {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new ImageTagRenderer(
                ContainerDependency::get($container, ThumbUrlBuilder::class),
                $config->getBool(ResponsiveImageConfigKey::SRCSET_ENABLED, true),
                $config->getBool(ResponsiveImageConfigKey::SRCSET_LAZY, true),
                $config->getString(
                    ResponsiveImageConfigKey::SRCSET_DEFAULT_SIZES,
                    '(max-width: 768px) 100vw, 640px',
                ),
            );
        })->setShared(true);

        $container->add(TwigExtension::class, static function () use ($container): TwigExtension {
            return new TwigExtension(
                ContainerDependency::get($container, ImageTagRenderer::class),
            );
        })->setShared(true);

        $container->add(ThumbController::class, static function () use ($container): ThumbController {
            return new ThumbController(
                ContainerDependency::get($container, ThumbService::class),
                ContainerDependency::get($container, ResponseFactoryInterface::class),
            );
        })->setShared(true);
    }

    /**
     * @return list<int>
     */
    private static function widths(ConfigInterface $config): array
    {
        $raw = $config->getArray(ResponsiveImageConfigKey::THUMBS_WIDTHS, [320, 640, 960, 1280]);
        $widths = [];
        foreach ($raw as $value) {
            if (is_int($value) && $value > 0) {
                $widths[] = $value;
                continue;
            }
            if (is_string($value) && ctype_digit($value)) {
                $widths[] = (int) $value;
            }
        }
        $widths = array_values(array_unique($widths));
        sort($widths);

        return $widths !== [] ? $widths : [320, 640, 960, 1280];
    }

    /**
     * @return array<string, string>
     */
    private static function publicMap(ConfigInterface $config): array
    {
        $raw = $config->getArray(ResponsiveImageConfigKey::PUBLIC_MAP, ['/media/' => 'media']);
        $map = [];
        foreach ($raw as $prefix => $storage) {
            if (is_string($prefix) && is_string($storage) && $prefix !== '' && $storage !== '') {
                $map[$prefix] = $storage;
            }
        }

        return $map !== [] ? $map : ['/media/' => 'media'];
    }
}
