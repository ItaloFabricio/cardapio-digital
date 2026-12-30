<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\Exception\OrderNotFoundException;
use App\Infrastructure\Http\MethodNotAllowedException;
use App\Infrastructure\Http\RouteNotFoundException;
use App\Presentation\Request\InvalidRequestBodyException;
use App\Presentation\Request\RequestBodyTooLargeException;
use App\Presentation\Request\ValidationException;
use App\Presentation\Response\HttpStatus;
use App\Presentation\Response\JsonResponse;
use DomainException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Transforma qualquer excecao em uma resposta HTTP.
 *
 * Regra de seguranca: so as mensagens de excecoes escritas por nos sao
 * exibidas ao cliente, e NUNCA uma mensagem que repita texto digitado
 * pelo usuario. Qualquer outra excecao vira "Erro interno do servidor"
 * e o detalhe tecnico vai apenas para o log.
 *
 * A ordem dos casos importa: o primeiro que combina vence, entao os mais
 * especificos vem antes dos mais genericos (DomainException).
 */
final class ExceptionHandler
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(Throwable $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof ValidationException => JsonResponse::validationFailed(
                $exception->getMessage(),
                $exception->errors(),
            ),
            // Mensagem fixa: a original repete o endereco digitado pelo usuario.
            $exception instanceof RouteNotFoundException => JsonResponse::error(
                HttpStatus::NotFound,
                'Recurso não encontrado.',
            ),
            // Mensagem fixa pelo mesmo motivo. O cabecalho Allow e exigido pelo
            // padrao HTTP e lista os metodos aceitos (valores definidos por nos).
            $exception instanceof MethodNotAllowedException => JsonResponse::error(
                HttpStatus::MethodNotAllowed,
                'Método não permitido para este recurso.',
            )->withHeader('Allow', implode(', ', $exception->allowedMethods())),
            $exception instanceof InvalidRequestBodyException => JsonResponse::error(
                HttpStatus::BadRequest,
                $exception->getMessage(),
            ),
            $exception instanceof RequestBodyTooLargeException => JsonResponse::error(
                HttpStatus::PayloadTooLarge,
                $exception->getMessage(),
            ),
            $exception instanceof OrderNotFoundException => JsonResponse::error(
                HttpStatus::NotFound,
                $exception->getMessage(),
            ),
            $exception instanceof DomainException => JsonResponse::error(
                HttpStatus::UnprocessableEntity,
                $exception->getMessage(),
            ),
            default => $this->unexpected($exception),
        };
    }

    private function unexpected(Throwable $exception): JsonResponse
    {
        // O detalhe tecnico vai para o log interno, nunca para o cliente.
        $this->logger->error('Erro inesperado ao tratar a requisição.', [
            'exception' => $exception,
        ]);

        return JsonResponse::error(HttpStatus::InternalServerError, 'Erro interno do servidor.');
    }
}