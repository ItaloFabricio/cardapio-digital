<?php

declare(strict_types=1);

use App\Infrastructure\Config\EnvironmentLoader;
use App\Infrastructure\Config\TimezoneConfigurator;
use App\Infrastructure\Container\ServiceContainer;
use App\Infrastructure\Http\Router;
use App\Infrastructure\Logging\FileLogger;
use App\Presentation\ApiRoutes;
use App\Presentation\CorsPolicy;
use App\Presentation\ExceptionHandler;
use App\Presentation\HttpKernel;
use App\Presentation\Request\HttpRequest;
use App\Presentation\Response\ResponseEmitter;

require dirname(__DIR__) . '/vendor/autoload.php';

// O log fica FORA de public/: nada ali dentro pode ser lido pela web.
$logger = new FileLogger(dirname(__DIR__) . '/storage/logs/app.log');
$exceptionHandler = new ExceptionHandler($logger);

try {
    // 1. Abrir o restaurante: ambiente, relogio, CORS e rotas.
    (new EnvironmentLoader())->load(dirname(__DIR__) . '/.env');
    (new TimezoneConfigurator())->configure($_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo');

    // Sem CORS_ALLOWED_ORIGINS, nenhum site de outra origem pode ler a API.
    $cors = CorsPolicy::fromList((string) ($_ENV['CORS_ALLOWED_ORIGINS'] ?? ''));

    $router = new Router();
    (new ApiRoutes(new ServiceContainer()))->register($router);

    // Le NO MAXIMO o limite + 1 byte: o byte extra basta para detectar o
    // excesso, e o resto do corpo nunca e carregado na memoria.
    $rawBody = (string) file_get_contents('php://input', false, null, 0, HttpRequest::MAX_BODY_BYTES + 1);

    // 2. Atender o cliente: texto cru entra, resposta sai.
    $response = (new HttpKernel($router, $exceptionHandler, $cors))->handle(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
        $rawBody,
        $_SERVER['HTTP_ORIGIN'] ?? null,
    );
} catch (Throwable $exception) {
    // Falha ao abrir o restaurante (ex.: .env ilegivel, fuso invalido, CORS invalido).
    $response = $exceptionHandler->handle($exception);
}

// 3. Entregar a resposta.
(new ResponseEmitter())->emit($response);