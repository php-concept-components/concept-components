<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Providers;

use Concept\Components\DebugBar\Support\ComponentsDataCollector;
use Concept\Components\DebugBar\Support\ConfigDataCollector;
use Concept\Components\DebugBar\Support\CustomDebugBar;
use Concept\Components\DebugBar\Support\DatabaseDataCollector;
use Concept\Components\DebugBar\Support\DebugBarConfigKey;
use Concept\Components\DebugBar\Support\ExtensionsDataCollector;
use Concept\Components\DebugBar\Support\MessagesDataCollector;
use Concept\Components\DebugBar\Support\RequestDataCollector;
use Concept\Components\DebugBar\Support\RouteDataCollector;
use Concept\Components\DebugBar\Support\TimelineDataCollector;
use Concept\Core\Container\ContainerDependency;
use Concept\Core\Http\Contracts\RequestContextInterface;
use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\DataMasker\Contracts\DataMaskerInterface;
use Concept\Extensions\Http\Routing\RouteDescriptor;
use Concept\Extensions\SessionSymfony\Contracts\SessionInterface;
use Concept\Extensions\Telemetry\TelemetryCollector;
use DebugBar\DataCollector\DataCollectorInterface;
use DebugBar\DataCollector\MemoryCollector;
use DebugBar\DataCollector\PhpInfoCollector;
use DebugBar\DataCollector\TimeDataCollector;
use DebugBar\JavascriptRenderer;
use League\Container\DefinitionContainerInterface;
use League\Container\ServiceProvider\AbstractServiceProvider;
use RuntimeException;

final class DebugBarServiceProvider extends AbstractServiceProvider
{
    /** Renderer appends `dist/*.min.{css,js}` itself. */
    private const string ASSETS_BASE_URL = '/components/debug-bar';

    public function provides(string $id): bool
    {
        $services = [
            CustomDebugBar::class,
            JavascriptRenderer::class,
            RequestDataCollector::class,
            PhpInfoCollector::class,
            MessagesDataCollector::class,
            TimeDataCollector::class,
            MemoryCollector::class,
            DatabaseDataCollector::class,
            RouteDataCollector::class,
            ComponentsDataCollector::class,
            ExtensionsDataCollector::class,
            TimelineDataCollector::class,
            ConfigDataCollector::class,
        ];

        return in_array($id, $services, true);
    }

    public function register(): void
    {
        /** @var DefinitionContainerInterface $container */
        $container = $this->getContainer();

        $this->registerCollectors($container);

        $container->add(CustomDebugBar::class, function () use ($container) {
            $config = ContainerDependency::get($container, ConfigInterface::class);

            return new CustomDebugBar($this->resolveCollectors($container, $config));
        })->setShared(true);

        $container->add(JavascriptRenderer::class, function () use ($container) {
            $debugBar = ContainerDependency::get($container, CustomDebugBar::class);
            $debugBarRenderer = $debugBar->getJavascriptRenderer();
            $debugBarRenderer->setBaseUrl(self::ASSETS_BASE_URL);

            return $debugBarRenderer;
        })->setShared(true);
    }

    private function registerCollectors(DefinitionContainerInterface $container): void
    {
        $container->add(RequestDataCollector::class, function () use ($container) {
            return new RequestDataCollector(
                ContainerDependency::get($container, RequestContextInterface::class),
                ContainerDependency::get($container, SessionInterface::class),
                ContainerDependency::get($container, TelemetryCollector::class),
                ContainerDependency::get($container, DataMaskerInterface::class),
            );
        })->setShared(true);

        $container->add(PhpInfoCollector::class, static fn () => new PhpInfoCollector())->setShared(true);
        $container->add(TimeDataCollector::class, static fn () => new TimeDataCollector())->setShared(true);
        $container->add(MemoryCollector::class, static fn () => new MemoryCollector())->setShared(true);

        $container->add(MessagesDataCollector::class, function () use ($container) {
            return new MessagesDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
            );
        })->setShared(true);

        $container->add(DatabaseDataCollector::class, function () use ($container) {
            return new DatabaseDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
            );
        })->setShared(true);

        $container->add(RouteDataCollector::class, function () use ($container) {
            return new RouteDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
                ContainerDependency::get($container, RouteDescriptor::class),
            );
        })->setShared(true);

        $container->add(ComponentsDataCollector::class, function () use ($container) {
            return new ComponentsDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
            );
        })->setShared(true);

        $container->add(ExtensionsDataCollector::class, function () use ($container) {
            return new ExtensionsDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
            );
        })->setShared(true);

        $container->add(TimelineDataCollector::class, function () use ($container) {
            return new TimelineDataCollector(
                ContainerDependency::get($container, TelemetryCollector::class),
            );
        })->setShared(true);

        $container->add(ConfigDataCollector::class, function () use ($container) {
            return new ConfigDataCollector(
                ContainerDependency::get($container, ConfigInterface::class),
                ContainerDependency::get($container, DataMaskerInterface::class),
            );
        })->setShared(true);
    }

    /**
     * @return list<DataCollectorInterface>
     */
    private function resolveCollectors(DefinitionContainerInterface $container, ConfigInterface $config): array
    {
        $collectors = [];

        foreach ($config->getArray(DebugBarConfigKey::COLLECTORS) as $index => $class) {
            if (!is_string($class) || $class === '') {
                throw new RuntimeException(sprintf(
                    'DebugBar collectors[%s] must be a non-empty class-string.',
                    (string) $index,
                ));
            }

            if (!is_a($class, DataCollectorInterface::class, true)) {
                throw new RuntimeException(sprintf(
                    'DebugBar collector %s must implement %s.',
                    $class,
                    DataCollectorInterface::class,
                ));
            }

            if (!$container->has($class)) {
                throw new RuntimeException(sprintf(
                    'DebugBar collector %s is not registered in the container. Bind it in an app service provider.',
                    $class,
                ));
            }

            $collectors[] = ContainerDependency::get($container, $class);
        }

        return $collectors;
    }
}
