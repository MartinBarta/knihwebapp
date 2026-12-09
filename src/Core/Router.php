<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Jednoduchý router: přiřadí URL a HTTP metodu k akci controlleru.
 *
 * Příklad: $router->get('/kniha/{id}', [BookController::class, 'show']);
 * Parametr {id} se předá metodě show() jako pojmenovaný argument $id.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, handler: array{0: class-string, 1: string}}> */
    private array $routes = [];

    /**
     * @param Closure(class-string): object $controllerFactory vytvoří instanci controlleru
     */
    public function __construct(private readonly Closure $controllerFactory)
    {
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(string $method, string $uri): string
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $path = $this->normalizePath($uri);
        $pathExists = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $pathExists = true;
                continue;
            }

            // Jen pojmenované parametry z URL, např. ['id' => '5']
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $route['handler'];
            $controller = ($this->controllerFactory)($class);

            return $controller->$action(...$params);
        }

        throw $pathExists ? HttpException::methodNotAllowed() : HttpException::notFound();
    }

    /** @param array{0: class-string, 1: string} $handler */
    private function add(string $method, string $path, array $handler): void
    {
        // /kniha/{id} → #^/kniha/(?P<id>[^/]+)$#
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path);

        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#u',
            'handler' => $handler,
        ];
    }

    private function normalizePath(string $uri): string
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');

        // /admin/ a /admin jsou stejná stránka
        return $path === '/' ? $path : rtrim($path, '/');
    }
}
