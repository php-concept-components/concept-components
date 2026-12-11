# Check the health of your Concept app

Run smoke checks from the CLI (`app:health`) or over JSON HTTP (`/health`, `/health/live`), and reuse the same report payload in an admin UI.

The **app assembles** which checks to run (`HealthRunner`). This package ships the runner, result types, built-in checks, console command, and token-protected HTTP endpoints.

## Installation

```bash
composer require php-concept/component-health
```

Register the component:

```php
use Concept\Components\Health\HealthComponent;

return [
    'components' => [
        'list' => [
            HealthComponent::class,
            // …
        ],
    ],
];
```

Enable components with console and HTTP as needed:

```php
$stack->add(new ComponentsBrick())->builder()
    ->setClasses(…)
    ->withConsole()
    ->withHttp();
```

```env
HEALTH_TOKEN=…   # openssl rand -hex 32
HEALTH_STRICT=false
```

Bind `HealthRunner` in an app service provider (required for CLI / `/health`).

## Configuration

Defaults come from the component (`health.php` next to `HealthComponent`) via `configPaths()` / `mergeDefaults`.

**Priority (weak → strong):** component defaults → app config → `.env`

| Key | Env | Default | Meaning |
|-----|-----|---------|---------|
| `health.token` | `HEALTH_TOKEN` | `''` | Shared secret for `GET /health?token=` |
| `health.strict` | `HEALTH_STRICT` | `false` | Treat warnings as failures (`passed` / HTTP 503) |

Constants: `Concept\Components\Health\Support\HealthConfigKey`.

## Usage

```php
use Concept\Components\Health\Checks\ComponentsPresentCheck;
use Concept\Components\Health\Checks\DatabasePingCheck;
use Concept\Components\Health\Checks\DiskSpaceCheck;
use Concept\Components\Health\Checks\EnvironmentCheck;
use Concept\Components\Health\Support\HealthRunner;

$container->add(HealthRunner::class, static function () use ($container): HealthRunner {
    $config = /* ConfigInterface */;
    $paths = /* PathManager */;

    return new HealthRunner([
        new EnvironmentCheck($config->getString('app.env'), 'production'),
        new DiskSpaceCheck($paths->root(), warningAbovePercentage: 70, failAbovePercentage: 90),
        new ComponentsPresentCheck(/* ComponentRegistry */),
        new DatabasePingCheck(/* ContainerInterface */),
        // new MyAppCheck(),
    ]);
})->setShared(true);
```

Without this binding, `app:health` / `/health` cannot resolve the runner.

## Built-in checks

| Check | Name | Notes |
|-------|------|--------|
| `EnvironmentCheck` | `environment` | Actual vs expected env (both required in ctor) |
| `DiskSpaceCheck` | `disk` | Used % + details Total/Used/Free |
| `ComponentsPresentCheck` | `components` | Registered component names |
| `DatabasePingCheck` | `database` | Soft-dep on Capsule; skip if missing |

Each result: `status`, short `message`, `details` map (may be empty).

`HealthRunner` catches `Throwable` per check → `HealthResult::fail` (one broken check does not take down the whole report).

## CLI

```bash
composer console app:health
composer console app:health disk
composer console -- app:health -v          # print details
composer console -- app:health --strict    # warnings → exit 1
```

Use `--` only when the command has flags (`-v`, `--strict`, …); otherwise Composer may swallow them.

## HTTP

Registered by the component (`routes.php`) when components HTTP is enabled:

| Endpoint | Auth | Response |
|----------|------|----------|
| `GET /health/live` | none | `{"status":"ok"}` — liveness (e.g. load balancer) |
| `GET /health?token=…` | `health.token` | Full `HealthReport::toArray(strict)` |

- Missing / wrong token → `401`
- Token empty in config → `503` (`Health token is not configured.`)
- `passed: true` → `200`, else → `503`

Example payload:

```json
{
  "passed": false,
  "counts": { "ok": 4, "warning": 0, "fail": 1, "skip": 0 },
  "checks": [
    {
      "name": "disk",
      "status": "fail",
      "message": "disk space critically low (92% used)",
      "details": {
        "Total": "218.0 GB",
        "Used": "200.9 GB",
        "Free": "17.1 GB"
      }
    }
  ]
}
```

## Custom checks

Implement `HealthCheckInterface` in the app and add an instance to the `HealthRunner` list:

```php
use Concept\Components\Health\Contracts\HealthCheckInterface;
use Concept\Components\Health\Support\HealthResult;

final class ApiUserPresentCheck implements HealthCheckInterface
{
    public function name(): string { return 'api-users'; }

    public function run(): HealthResult
    {
        return HealthResult::ok('1 user(s)', ['Count' => 1]);
    }
}
```

## Notes

- Admin HTML UI is **not** part of this package — build it in the app from `toArray()`.
- Soft product scaffold: the app owns check selection and any UI around the report.
