<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

/**
 * Router HTTP minimalista, construido para fins de estudo.
 *
 * Conceitos de POO demonstrados aqui:
 * - Encapsulamento: a lista de rotas ($routes) e privada; ninguem de fora
 *   manipula o array diretamente, so atraves de get()/post().
 * - Composicao: o Router "tem" uma colecao de Route (composicao, nao heranca).
 *
 * Suporta parametros dinamicos no formato /produtos/{id}.
 */
final class Router implements RouterInterface
{
    /** @var list<Route> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, callable $handler): void
    {
        $this->routes[] = new Route($method, $path, $handler);
    }

    public function dispatch(string $method, string $uri, array $extraArguments = []): mixed
    {
        $path = $this->normalizePath($uri);
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = $route->matchPath($path);

            if ($params === null) {
                continue;
            }

            if ($route->matchesMethod($method)) {
                return ($route->handler)(...$extraArguments, ...$params);
            }

            // O caminho existe, mas para outro metodo: guarda para o 405.
            $allowedMethods[] = $route->method();
        }

        if ($allowedMethods !== []) {
            $allowedMethods = array_values(array_unique($allowedMethods));
            sort($allowedMethods);

            throw MethodNotAllowedException::forMethods($method, $path, $allowedMethods);
        }

        throw RouteNotFoundException::forUri($method, $path);
    }

    private function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        return rtrim($path, '/') ?: '/';
    }
}