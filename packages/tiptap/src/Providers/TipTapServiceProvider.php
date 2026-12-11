<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Providers;

use Concept\Components\TipTap\Support\ContentConverter;
use League\Container\ServiceProvider\AbstractServiceProvider;

final class TipTapServiceProvider extends AbstractServiceProvider
{
    public function provides(string $id): bool
    {
        return $id === ContentConverter::class;
    }

    public function register(): void
    {
        $this->getContainer()->add(ContentConverter::class)->setShared(true);
    }
}
