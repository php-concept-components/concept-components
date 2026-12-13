<?php declare(strict_types=1);

use Concept\Components\ResponsiveImage\Http\ThumbController;
use League\Route\Router;

/** @var Router $router */

$router->get('/thumbs/{width:number}/{storage}/{path:.+}', [ThumbController::class, 'show'])
    ->setName('image.thumb');
