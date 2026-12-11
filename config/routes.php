<?php

declare(strict_types=1);

/*
 * Přehled všech adres aplikace na jednom místě.
 */

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\BookController;
use App\Controller\ImportController;
use App\Core\Router;

return static function (Router $router): void {
    // Veřejná část
    $router->get('/', [BookController::class, 'index']);
    $router->get('/kniha/{id}', [BookController::class, 'show']);
    $router->get('/tisk', [BookController::class, 'print']);

    // Přihlášení
    $router->get('/admin/prihlaseni', [AuthController::class, 'showLogin']);
    $router->post('/admin/prihlaseni', [AuthController::class, 'login']);
    $router->post('/admin/odhlaseni', [AuthController::class, 'logout']);

    // Administrace (jen pro přihlášené)
    $router->get('/admin', [AdminController::class, 'books']);
    $router->get('/admin/knihy/nova', [AdminController::class, 'create']);
    $router->post('/admin/knihy/nova', [AdminController::class, 'store']);
    $router->post('/admin/knihy/{id}/smazat', [AdminController::class, 'delete']);

    // Import knih ze souboru (CSV z Excelu nebo JSON)
    $router->get('/admin/import', [ImportController::class, 'show']);
    $router->post('/admin/import/pripravene', [ImportController::class, 'importPrepared']);
    $router->post('/admin/import/soubor', [ImportController::class, 'importUpload']);
    $router->get('/admin/import/nahled', [ImportController::class, 'showPreview']);
    $router->post('/admin/import/potvrdit', [ImportController::class, 'confirmUpload']);
    $router->post('/admin/import/zrusit', [ImportController::class, 'cancelUpload']);
};
