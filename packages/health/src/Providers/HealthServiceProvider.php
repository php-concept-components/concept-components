<?php declare(strict_types=1);

namespace Concept\Components\Health\Providers;

use Concept\Components\Health\Commands\AppHealthCommand;
use Concept\Components\Health\Support\HealthRunner;
use Concept\Core\Container\ContainerDependency;
use League\Container\ServiceProvider\AbstractServiceProvider;

/** Binds AppHealthCommand. HealthRunner (check list) is provided by the app. */
final class HealthServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return $id === AppHealthCommand::class;
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(AppHealthCommand::class, static function() use ($container): AppHealthCommand {
            return new AppHealthCommand(
                ContainerDependency::get($container, HealthRunner::class),
            );
        })->setShared(true);
    }
}
