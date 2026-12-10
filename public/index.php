<?php

declare(strict_types=1);

/*
 * Front controller – všechny požadavky (kromě existujících souborů jako CSS a JS)
 * přesměruje .htaccess sem. Odtud se podle URL zavolá správný controller.
 */

use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Redirect;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Repository\UserRepository;
use App\Service\Auth;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$debug = (bool) getenv('APP_DEBUG');

// Bezpečnostní hlavičky: zákaz vložení stránky do cizího webu (clickjacking),
// načítání skriptů a stylů jen z vlastní domény
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

$session = new Session();
$session->start();

$db = Database::fromEnvironment();

// Data dostupná ve všech šablonách (navigace, flash zprávy, CSRF token)
$view = new View($root . '/templates');
$view->share('currentPath', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$view->share('session', $session);
$view->share('csrf', new Csrf($session));
$view->share('authUser', (new Auth($session, new UserRepository($db)))->user());

$router = new Router(fn (string $class) => new $class($view, $db, $session));
(require $root . '/config/routes.php')($router);

try {
    echo $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Redirect $redirect) {
    header('Location: ' . $redirect->url, true, 303);
} catch (HttpException $e) {
    http_response_code($e->getCode());
    echo $view->render('error', [
        'title' => match ($e->getCode()) {
            403 => 'Přístup odepřen',
            404 => 'Stránka nenalezena',
            default => 'Chyba požadavku',
        },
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
