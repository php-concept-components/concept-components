<?php declare(strict_types=1);

namespace Concept\Components\Finder\Providers;

use Concept\Components\Finder\Http\FinderApiController;
use Concept\Components\Finder\Support\FilenameNormalizer;
use Concept\Components\Finder\Support\FinderConfigKey;
use Concept\Components\Finder\Support\PsrSymfonyBridge;
use Concept\Components\Finder\Support\UploadPolicy;
use Concept\Core\Container\ContainerDependency;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use League\Container\ServiceProvider\AbstractServiceProvider;
use Ozdemir\VueFinder\Actions\VueFinderActionFactory;
use Ozdemir\VueFinder\VueFinderBuilder;
use Ozdemir\VueFinder\VueFinderCore;

final class FinderServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return in_array($id, [
            VueFinderCore::class,
            VueFinderActionFactory::class,
            FinderApiController::class,
            PsrSymfonyBridge::class,
            UploadPolicy::class,
            FilenameNormalizer::class,
        ], true);
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(PsrSymfonyBridge::class)->setShared(true);
        $container->add(FilenameNormalizer::class)->setShared(true);

        $container->add(UploadPolicy::class, static function () use ($container): UploadPolicy {
            $config = ContainerDependency::get($container, ConfigInterface::class);
            /** @var list<string> $mimes */
            $mimes = array_values(array_filter(
                $config->getStringList(FinderConfigKey::ALLOWED_MIMES, []),
                static fn (string $rule): bool => $rule !== '',
            ));

            return new UploadPolicy(
                $config->getInt(FinderConfigKey::MAX_UPLOAD_BYTES, 10_485_760),
                $mimes,
            );
        })->setShared(true);

        $container->add(VueFinderCore::class, static function () use ($container): VueFinderCore {
            $filesystems = ContainerDependency::get($container, FilesystemRegistry::class);
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return (new VueFinderBuilder())
                ->withStorages($filesystems->getAdapters())
                ->withConfig([
                    'publicLinks' => $config->getArray(FinderConfigKey::PUBLIC_LINKS, []),
                    'publicExclusions' => $config->getArray(FinderConfigKey::PUBLIC_EXCLUSIONS, []),
                ])
                ->buildCore();
        })->setShared(true);

        $container->add(VueFinderActionFactory::class, static function () use ($container): VueFinderActionFactory {
            return new VueFinderActionFactory(
                ContainerDependency::get($container, VueFinderCore::class),
            );
        })->setShared(true);

        $container->add(FinderApiController::class, static function () use ($container): FinderApiController {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new FinderApiController(
                ContainerDependency::get($container, VueFinderActionFactory::class),
                ContainerDependency::get($container, PsrSymfonyBridge::class),
                ContainerDependency::get($container, UploadPolicy::class),
                ContainerDependency::get($container, FilenameNormalizer::class),
                ContainerDependency::get($container, FilesystemRegistry::class),
                $config->getBool(FinderConfigKey::NORMALIZE_FILENAMES, true),
            );
        })->setShared(true);
    }
}
