<?php

declare(strict_types=1);

/*
 * Přehled všech adres aplikace na jednom místě.
 */

use App\Controller\BookController;
use App\Core\Router;

return static function (Router $router): void {
    // Veřejná část
    $router->get('/', [BookController::class, 'index']);
    $router->get('/kniha/{id}', [BookController::class, 'show']);
    $router->get('/tisk', [BookController::class, 'print']);
};
