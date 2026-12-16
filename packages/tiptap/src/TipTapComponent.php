<?php declare(strict_types=1);

namespace Concept\Components\TipTap;

use Concept\Components\TipTap\Extensions\TwigExtension;
use Concept\Components\TipTap\Providers\TipTapServiceProvider;
use Concept\Extensions\Components\Contracts\ComponentInterface;
use Concept\Extensions\PathManager\PathManager;

final class TipTapComponent implements ComponentInterface
{
    private const string NAME = 'TipTap';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'TipTap rich text editor field (Twig + bundled assets + PHP HTML/JSON helpers).';
    private const string VIEW_NAMESPACE = 'tiptap';
    private const string PUBLIC_PATH_KEY = 'public';
    private const string ASSETS_TARGET = 'components/tiptap';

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
            TipTapServiceProvider::class,
        ];
    }

    public function seeders(): array
    {
        return [];
    }

    public function migrationPaths(): array
    {
        return [];
    }

    public function configPaths(): array
    {
        return [
            $this->componentDir . '/tiptap.php',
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
            $this->componentRootDir . '/assets/tiptap-editor.css' => $target . '/tiptap-editor.css',
            $this->componentRootDir . '/assets/tiptap-editor.js' => $target . '/tiptap-editor.js',
        ];
    }
}
