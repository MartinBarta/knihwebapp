<?php

declare(strict_types=1);

/*
 * Front controller – všechny požadavky (kromě existujících souborů jako CSS a JS)
 * přesměruje .htaccess sem. Odtud se podle URL zavolá správný controller.
 */

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\View;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$debug = (bool) getenv('APP_DEBUG');

$view = new View($root . '/templates');
$view->share('currentPath', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

$db = Database::fromEnvironment();

$router = new Router(fn (string $class) => new $class($view, $db));
(require $root . '/config/routes.php')($router);

try {
    echo $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (HttpException $e) {
    http_response_code($e->getCode());
    echo $view->render('error', [
        'title' => $e->getCode() === 404 ? 'Stránka nenalezena' : 'Chyba požadavku',
        'status' => $e->getCode(),
        'message' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo $view->render('error', [
        'title' => 'Něco se pokazilo',
        'status' => 500,
        'message' => 'Omlouváme se, při zpracování požadavku došlo k chybě. Zkuste to prosím znovu.',
        'exception' => $debug ? $e : null,
    ]);
}
