<?php declare(strict_types=1);

namespace Concept\Components\Tags;

use Concept\Components\Tags\Extensions\TwigExtension;
use Concept\Components\Tags\Providers\TagsServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;
use Concept\Extensions\PathManager\PathManager;

final class TagsComponent implements ComponentInterface
{
    private const string NAME = 'Tags';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'Polymorphic tags (taggables pivot, palette, Twig helpers).';
    private const string VIEW_NAMESPACE = 'tags';
    private const string PUBLIC_PATH_KEY = 'public';
    private const string ASSETS_TARGET = 'components/tags';

    private string $componentDir = __DIR__;
    private string $componentRootDir;

    public function __construct(
        private readonly PathManager $pathManager,
    ) {
        $this->componentRootDir = dirname($this->componentDir);
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function version(): string
    {
        return self::VERSION;
    }

    public function description(): string
    {
        return self::DESCRIPTION;
    }

    public function routes(): ?string
    {
        return null;
    }

    public function providers(): array
    {
        return [
            TagsServiceProvider::class,
        ];
    }

    public function seeders(): array
    {
        return [];
    }

    public function migrationPaths(): array
    {
        return [
            $this->componentDir . '/Database/Migrations',
        ];
    }

    public function configPaths(): array
    {
        return [
            $this->componentDir . '/tags.php',
        ];
    }

    public function commands(): array
    {
        return [];
    }

    public function viewExtensions(): array
    {
        return [
            TwigExtension::class,
        ];
    }

    public function viewPaths(): array
    {
        return [
            self::VIEW_NAMESPACE => $this->componentRootDir . '/views',
        ];
    }

    public function viewRouteNamespace(): array
    {
        return [];
    }

    public function assets(): array
    {
        $target = $this->pathManager->get(self::PUBLIC_PATH_KEY, self::ASSETS_TARGET);

        return [
            $this->componentRootDir . '/assets/tag-badge.css' => $target . '/tag-badge.css',
        ];
    }
}
