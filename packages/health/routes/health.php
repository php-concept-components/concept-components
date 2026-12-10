<?php declare(strict_types=1);

use Concept\Components\Health\Http\HealthController;
use Concept\Components\Health\Http\VerifyHealthTokenMiddleware;
use League\Route\RouteGroup;
use League\Route\Router;

/** @var Router $router */

$router->get('/health/live', [HealthController::class, 'live'])->setName('health.live');

$router->group('', function(RouteGroup $router): void {
    $router->get('/health', [HealthController::class, 'index'])->setName('health');
})->lazyMiddlewares([
    VerifyHealthTokenMiddleware::class,
]);
