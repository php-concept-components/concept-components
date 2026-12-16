<?php declare(strict_types=1);

namespace Concept\Components\FormFields;

use Concept\Extensions\Components\Contracts\ComponentInterface;
use Concept\Extensions\PathManager\PathManager;

final class FormFieldsComponent implements ComponentInterface
{
    private const string NAME = 'FormFields';
    private const string VERSION = '1.0.0';
    private const string DESCRIPTION = 'Reusable admin form fields (Twig partials + assets).';
    private const string VIEW_NAMESPACE = 'form-fields';
    private const string PUBLIC_PATH_KEY = 'public';
    private const string ASSETS_TARGET = 'components/form-fields';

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
        return [];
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
            $this->componentDir . '/form-fields.php',
        ];
    }

    public function commands(): array
    {
        return [];
    }

    public function viewExtensions(): array
    {
        return [];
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
            $this->componentRootDir . '/assets/bootstrap-icon.css' => $target . '/bootstrap-icon.css',
            $this->componentRootDir . '/assets/bootstrap-icon.js' => $target . '/bootstrap-icon.js',
            $this->componentRootDir . '/assets/color.css' => $target . '/color.css',
            $this->componentRootDir . '/assets/color.js' => $target . '/color.js',
            $this->componentRootDir . '/assets/color-palette.css' => $target . '/color-palette.css',
        ];
    }
}
