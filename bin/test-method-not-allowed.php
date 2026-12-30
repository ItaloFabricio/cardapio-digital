<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Http\Router;
use App\Infrastructure\Logging\FileLogger;
use App\Presentation\ExceptionHandler;
use App\Presentation\HttpKernel;
use App\Presentation\Response\JsonResponse;

// Rotas de teste: /products so aceita GET, /orders so POST e /items aceita os dois.
$router = new Router();

$router->get('/products', static fn (): JsonResponse => JsonResponse::ok(['ok' => true]));
$router->post('/orders', static fn (): JsonResponse => JsonResponse::ok(['ok' => true]));
$router->get('/items', static fn (): JsonResponse => JsonResponse::ok(['ok' => true]));
$router->post('/items', static fn (): JsonResponse => JsonResponse::ok(['ok' => true]));

$kernel = new HttpKernel($router, new ExceptionHandler(new FileLogger('php://stderr')));

$requests = [
    'GET /products (método certo)' => ['GET', '/products'],
    'POST /products (método errado)' => ['POST', '/products'],
    'DELETE /products (método errado)' => ['DELETE', '/products'],
    'GET /orders (método errado)' => ['GET', '/orders'],
    'PUT /items (dois métodos aceitos)' => ['PUT', '/items'],
    'GET /nao-existe (caminho que não existe)' => ['GET', '/nao-existe'],
];

$number = 1;

foreach ($requests as $label => [$method, $uri]) {
    $response = $kernel->handle($method, $uri, '');

    echo "{$number}) {$label}\n";
    echo "   status: {$response->status()->value} {$response->status()->name}\n";
    echo '   Allow: ' . ($response->headers()['Allow'] ?? '(não enviado)') . "\n";
    echo "   corpo: {$response->toJson()}\n\n";

    $number++;
}