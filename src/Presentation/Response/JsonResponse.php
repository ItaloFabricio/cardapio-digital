<?php

declare(strict_types=1);

namespace App\Presentation\Response;

/**
 * Descreve uma resposta HTTP em JSON: status, cabecalhos e conteudo.
 */
final class JsonResponse
{
    /**
     * Cabecalhos que instruem o navegador a se proteger. Valem para TODA
     * resposta da API, inclusive as de erro.
     */
    private const SECURITY_HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
        'Referrer-Policy' => 'no-referrer',
        'Cache-Control' => 'no-store',
    ];

    /**
     * @param array<mixed> $data
     */
    private function __construct(
        private readonly HttpStatus $status,
        private readonly array $data,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function ok(array $data): self
    {
        return new self(HttpStatus::Ok, $data);
    }

    /**
     * @param array<mixed> $data
     */
    public static function created(array $data): self
    {
        return new self(HttpStatus::Created, $data);
    }

    public static function error(HttpStatus $status, string $message): self
    {
        return new self($status, ['error' => $message]);
    }

    /**
     * Resposta 422 com a lista de campos invalidos (campo => mensagem).
     *
     * @param array<string, string> $errors
     */
    public static function validationFailed(string $message, array $errors): self
    {
        return new self(HttpStatus::UnprocessableEntity, [
            'error' => $message,
            'details' => $errors,
        ]);
    }

    public function status(): HttpStatus
    {
        return $this->status;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return ['Content-Type' => 'application/json; charset=utf-8'] + self::SECURITY_HEADERS;
    }

    public function toJson(): string
    {
        return json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}