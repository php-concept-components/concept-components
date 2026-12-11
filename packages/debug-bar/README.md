# Debug your Concept app in the browser

A development toolbar for HTML responses, built on [php-debugbar](https://github.com/php-debugbar/php-debugbar).

Register **only in dev**. The middleware stays inactive when `app.debug` is `false`.

Collectors are **opt-in**: the package registers built-in collector classes in the container; the **app lists** which ones to put on the bar. Nothing is enabled by default — want a debug bar, choose what you need.

## Requirements

- `TelemetryBrick` (+ event subscribers that fill the collector — see app wiring in skeleton/sandbox)
- Session, data-masker, HTTP, PathManager path key `public`
- Do not put this component in production `components.list`

## Installation

```bash
composer require php-concept/component-debug-bar --dev
```

Register only under the dev config layer:

```php
use Concept\Components\DebugBar\DebugBarComponent;

// config/dev/components.php
return [
    'components' => [
        'list' => [
            DebugBarComponent::class,
            // …
        ],
    ],
];
```

```php
$stack->add(new ComponentsBrick())->builder()
    ->setClasses(…)
    ->withHttp();
```

```bash
composer console component:publish-assets
```

```env
APP_DEBUG=true
```

## Configuration

Defaults come from the component (`debug-bar.php` next to `DebugBarComponent`) via `configPaths()` / `mergeDefaults`.

**Priority (weak → strong):** component defaults → app config → `.env` (no env keys yet)

`debug_bar.collectors` is an empty list in the package. The app **must** declare the class-strings it wants:

```php
// config/dev/debug-bar.php
use Concept\Components\DebugBar\Support\DatabaseDataCollector;
use Concept\Components\DebugBar\Support\RequestDataCollector;
use DebugBar\DataCollector\MemoryCollector;
use DebugBar\DataCollector\PhpInfoCollector;
use DebugBar\DataCollector\TimeDataCollector;

return [
    'debug_bar' => [
        'collectors' => [
            RequestDataCollector::class,
            PhpInfoCollector::class,
            TimeDataCollector::class,
            MemoryCollector::class,
            DatabaseDataCollector::class,
            // …add or omit from the catalog below
        ],
    ],
];
```

Smaller bar = shorter list. Constants: `Concept\Components\DebugBar\Support\DebugBarConfigKey`.

## Usage

- `DebugBarMiddleware` is registered via component routes (global lazy middleware)
- Runs only when `app.debug` is `true`
- Injects into `Content-Type: text/html` responses that contain `</body>` (JSON/APIs stay clean even in a browser)
- Assets base URL: `/components/debug-bar` (php-debugbar loads `dist/debugbar.min.{css,js}`)

## Collectors (catalog)

Built-ins are registered by `DebugBarServiceProvider`. List only what you need:

| Class | Source |
|-------|--------|
| `RequestDataCollector` | Request + session (masked) |
| `PhpInfoCollector` / `TimeDataCollector` / `MemoryCollector` | php-debugbar built-ins |
| `MessagesDataCollector` | Telemetry `log.recorded` |
| `DatabaseDataCollector` | Telemetry `db.query_executed` |
| `RouteDataCollector` | Telemetry route invoke + `RouteDescriptor` |
| `ComponentsDataCollector` / `ExtensionsDataCollector` | Framework telemetry |
| `TimelineDataCollector` | Selected framework/HTTP/view events |
| `ConfigDataCollector` | Full config via `DataMaskerInterface` |

Telemetry-backed collectors expect event/context names from `Support\TelemetryEvent` / `Support\TelemetryKey`. Align app emitters with those strings.

## Custom collectors

Same path as built-ins: implement → bind → list. The toolbar tab comes from `getName()` / `getWidgets()`, not from the config entry order.

**1. Collector** (`DataCollector` + `Renderable`):

```php
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\Renderable;

final class AppInfoDataCollector extends DataCollector implements Renderable
{
    private const string NAME = 'app';

    public function getName(): string
    {
        return self::NAME;
    }

    public function collect(): array
    {
        return [
            'data' => [
                'Name' => $this->getDataFormatter()->formatVar('My App'),
            ],
            'count' => 1,
        ];
    }

    public function getWidgets(): array
    {
        return [
            self::NAME => [
                'icon' => 'desktop',
                'widget' => 'PhpDebugBar.Widgets.VariableListWidget',
                'map' => self::NAME . '.data',
                'default' => '{}',
            ],
            self::NAME . ':badge' => [
                'map' => self::NAME . '.count',
                'default' => 0,
            ],
        ];
    }
}
```

**2. Bind** in an app service provider:

```php
$container->add(AppInfoDataCollector::class, static function () use ($container): AppInfoDataCollector {
    return new AppInfoDataCollector(/* deps */);
})->setShared(true);
```

**3. List** in `config/dev/debug-bar.php`:

```php
'collectors' => [
    AppInfoDataCollector::class,
    RequestDataCollector::class,
    // …
],
```

If the class is not in the container, boot fails with a clear error — no silent skip.

## Notes

- Soft product scaffold for local debugging.
- No migrations or Twig views.
