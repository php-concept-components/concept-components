<?php declare(strict_types=1);

namespace Concept\Components\NestedSet\Providers;

use Concept\Components\NestedSet\Schema\NestedSetSchema;
use Illuminate\Database\Schema\Blueprint;
use League\Container\ServiceProvider\AbstractServiceProvider;
use League\Container\ServiceProvider\BootableServiceProviderInterface;

/**
 * Registers Blueprint macros: nestedSet() / dropNestedSet().
 * Requires Capsule (extension-database-eloquent) already booted with an event dispatcher.
 */
final class NestedSetServiceProvider extends AbstractServiceProvider implements BootableServiceProviderInterface
{
    private static bool $macrosRegistered = false;

    public function provides(string $id): bool
    {
        return false;
    }

    public function register(): void
    {
    }

    public function boot(): void
    {
        if (self::$macrosRegistered) {
            return;
        }

        Blueprint::macro('nestedSet', function (): void {
            NestedSetSchema::columns($this);
        });

        Blueprint::macro('dropNestedSet', function (): void {
            NestedSetSchema::dropColumns($this);
        });

        self::$macrosRegistered = true;
    }
}
