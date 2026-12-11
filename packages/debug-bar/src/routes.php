<?php declare(strict_types=1);

use Concept\Components\DebugBar\Middleware\DebugBarMiddleware;
use League\Route\Router;

/** @var Router $router */

$router->lazyMiddleware(DebugBarMiddleware::class);
