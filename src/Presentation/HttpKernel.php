<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Infrastructure\Http\RouterInterface;
use App\Presentation\Request\HttpRequest;
use App\Presentation\Response\JsonResponse;
use LogicException;
use Throwable;

/**
 * Transforma uma requisicao (metodo, endereco e corpo, em texto) em uma
 * resposta JsonResponse.
 *
 * Nao le variaveis globais e nao envia nada: recebe dados crus e
 * devolve um objeto. Qualquer excecao e entregue ao ExceptionHandler,
 * que decide a resposta. A CorsPolicy decide quais sites podem ler as
 * respostas pelo navegador; por padrao ela vem desligada.
 */
final class HttpKernel
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ExceptionHandler $exceptionHandler,
        private readonly CorsPolicy $cors = new CorsPolicy(),
    ) {
    }

    public function handle(
        string $method,
        string $uri,
        string $rawBody,
        ?string $origin = null,
    ): JsonResponse {
        // O preflight e respondido ANTES de tudo: nao tem corpo para ler
        // e nenhuma rota OPTIONS foi registrada.
        if (strtoupper($method) === 'OPTIONS') {
            $preflight = $this->cors->preflightResponse($origin);

            if ($preflight !== null) {
                return $preflight;
            }
        }

        // Os cabecalhos de CORS vao em TODA resposta, inclusive as de erro:
        // sem eles, o site nao conseguiria nem ler a mensagem do erro.
        return $this->cors->applyTo($this->process($method, $uri, $rawBody), $origin);
    }

    private function process(string $method, string $uri, string $rawBody): JsonResponse
    {
        try {
            $request = HttpRequest::fromRaw($method, $uri, $rawBody);

            $response = $this->router->dispatch(
                $request->method(),
                $request->path(),
                [$request],
            );

            if (!$response instanceof JsonResponse) {
                throw new LogicException('Todo handler de rota deve retornar um JsonResponse.');
            }

            return $response;
        } catch (Throwable $exception) {
            return $this->exceptionHandler->handle($exception);
        }
    }
}