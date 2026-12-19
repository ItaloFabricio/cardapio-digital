<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Http\Router;
use App\Infrastructure\Logging\FileLogger;
use App\Presentation\ExceptionHandler;
use App\Presentation\HttpKernel;
use App\Presentation\Request\ApplyCouponRequest;
use App\Presentation\Request\CreateOrderRequest;
use App\Presentation\Request\HttpRequest;
use App\Presentation\Response\JsonResponse;

// Rotas de teste: so VALIDAM a entrada (nao usam banco nem Services).
$router = new Router();

$router->post('/orders', static function (HttpRequest $request): JsonResponse {
    CreateOrderRequest::fromBody($request->body());

    return JsonResponse::ok(['valid' => true]);
});

$router->post('/coupons/simulate', static function (HttpRequest $request): JsonResponse {
    ApplyCouponRequest::fromBody($request->body());

    return JsonResponse::ok(['valid' => true]);
});

$kernel = new HttpKernel($router, new ExceptionHandler(new FileLogger('php://stderr')));

// Monta um corpo valido com EXATAMENTE $bytes bytes, enchendo um campo extra.
$bodyOfSize = static function (int $bytes): string {
    $prefix = '{"items":[{"productId":1,"quantity":1}],"x":"';
    $suffix = '"}';

    return $prefix . str_repeat('a', $bytes - strlen($prefix) - strlen($suffix)) . $suffix;
};

// Monta um pedido com a quantidade de itens informada.
$orderWithItems = static fn (int $count): string => json_encode(
    ['items' => array_fill(0, $count, ['productId' => 1, 'quantity' => 1])],
    JSON_THROW_ON_ERROR,
);

$limit = HttpRequest::MAX_BODY_BYTES;

$scenarios = [
    'Pedido normal' => ['/orders', '{"items":[{"productId":1,"quantity":2}]}'],
    "Corpo com exatamente {$limit} bytes (no limite)" => ['/orders', $bodyOfSize($limit)],
    'Corpo com ' . ($limit + 1) . ' bytes (um acima do limite)' => ['/orders', $bodyOfSize($limit + 1)],
    'JSON aninhado demais (20 níveis)' => ['/orders', str_repeat('{"a":', 20) . '1' . str_repeat('}', 20)],
    'Pedido com 50 itens (no limite)' => ['/orders', $orderWithItems(50)],
    'Pedido com 51 itens (um acima do limite)' => ['/orders', $orderWithItems(51)],
    'Quantidade 99 (no limite)' => ['/orders', '{"items":[{"productId":1,"quantity":99}]}'],
    'Quantidade 100 (um acima do limite)' => ['/orders', '{"items":[{"productId":1,"quantity":100}]}'],
    'Simulação de cupom com total de R$ 1.000.000,00 (no limite)' => ['/coupons/simulate', '{"code":"PROMO10","orderTotalCents":100000000}'],
    'Simulação de cupom com R$ 1.000.000,01 (um acima do limite)' => ['/coupons/simulate', '{"code":"PROMO10","orderTotalCents":100000001}'],
];

$number = 1;

foreach ($scenarios as $label => [$uri, $body]) {
    $response = $kernel->handle('POST', $uri, $body);

    echo "{$number}) {$label}\n";
    echo "   status: {$response->status()->value} {$response->status()->name}\n";
    echo "   corpo: {$response->toJson()}\n\n";

    $number++;
}