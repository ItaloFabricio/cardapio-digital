<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Http\Router;
use App\Infrastructure\Logging\FileLogger;
use App\Presentation\CorsPolicy;
use App\Presentation\ExceptionHandler;
use App\Presentation\HttpKernel;
use App\Presentation\Response\JsonResponse;

$router = new Router();
$router->get('/products', static fn (): JsonResponse => JsonResponse::ok(['data' => []]));
$router->post('/orders', static fn (): JsonResponse => JsonResponse::ok(['ok' => true]));

$handler = new ExceptionHandler(new FileLogger('php://stderr'));

// A lista traz espacos, uma barra final e uma virgula sobrando de proposito:
// a politica normaliza tudo isso.
$policy = CorsPolicy::fromList('http://localhost:3000, http://localhost:5173/ ,');

$withCors = new HttpKernel($router, $handler, $policy);
$withoutCors = new HttpKernel($router, $handler);

$corsHeaders = [
    'Access-Control-Allow-Origin',
    'Access-Control-Allow-Methods',
    'Access-Control-Allow-Headers',
    'Access-Control-Max-Age',
    'Vary',
    'Allow',
];

$scenarios = [
    ['Sem cabeçalho Origin (curl ou mesma origem)', $withCors, 'GET', '/products', null],
    ['Origem permitida (http://localhost:3000): GET /products', $withCors, 'GET', '/products', 'http://localhost:3000'],
    ['Origem cadastrada com barra final (http://localhost:5173)', $withCors, 'GET', '/products', 'http://localhost:5173'],
    ['Origem NÃO permitida (http://site-malicioso.com)', $withCors, 'GET', '/products', 'http://site-malicioso.com'],
    ['Preflight de origem permitida: OPTIONS /orders', $withCors, 'OPTIONS', '/orders', 'http://localhost:3000'],
    ['Preflight de origem NÃO permitida: OPTIONS /orders', $withCors, 'OPTIONS', '/orders', 'http://site-malicioso.com'],
    ['Erro 404 com origem permitida', $withCors, 'GET', '/nao-existe', 'http://localhost:3000'],
    ['CORS desligado (sem lista) com uma origem qualquer', $withoutCors, 'GET', '/products', 'http://localhost:3000'],
];

$number = 1;

foreach ($scenarios as [$label, $kernel, $method, $uri, $origin]) {
    $response = $kernel->handle($method, $uri, '', $origin);
    $headers = $response->headers();

    echo "{$number}) {$label}\n";
    echo "   status: {$response->status()->value} {$response->status()->name}\n";

    $printed = false;

    foreach ($corsHeaders as $name) {
        if (isset($headers[$name])) {
            echo "   {$name}: {$headers[$name]}\n";
            $printed = true;
        }
    }

    if (!$printed) {
        echo "   (nenhum cabeçalho de CORS)\n";
    }

    echo "\n";
    $number++;
}

echo "9) Configuração inválida, com \"*\"\n";

try {
    CorsPolicy::fromList('*');
    echo "   ERRO: deveria ter sido recusada\n";
} catch (InvalidArgumentException $exception) {
    echo '   RECUSADA -> ' . $exception->getMessage() . "\n";
}