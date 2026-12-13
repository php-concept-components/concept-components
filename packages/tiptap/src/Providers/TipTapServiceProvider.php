<?php declare(strict_types=1);

namespace Concept\Components\TipTap\Providers;

use Concept\Components\TipTap\Support\ContentConverter;
use League\Container\ServiceProvider\AbstractServiceProvider;
use Psr\Container\ContainerInterface;

final class TipTapServiceProvider extends AbstractServiceProvider
{
    private const string IMAGE_REWRITER = 'Concept\\Components\\ResponsiveImage\\Support\\ImageHtmlRewriter';

    public function provides(string $id): bool
    {
        return $id === ContentConverter::class;
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(ContentConverter::class, static function () use ($container): ContentConverter {
            return new ContentConverter(self::resolveImageRewriter($container));
        })->setShared(true);
    }

    private static function resolveImageRewriter(ContainerInterface $container): ?object
    {
        if (!class_exists(self::IMAGE_REWRITER)) {
            return null;
        }
        if (!$container->has(self::IMAGE_REWRITER)) {
            return null;
        }

        $resolved = $container->get(self::IMAGE_REWRITER);

        return is_object($resolved) ? $resolved : null;
    }
}
