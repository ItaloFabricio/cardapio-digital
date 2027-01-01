<?php

declare(strict_types=1);

namespace App\Presentation\Response;

/**
 * Descreve uma resposta HTTP em JSON: status, cabecalhos e conteudo.
 *
 * Esta classe apenas DESCREVE a resposta. Quem realmente a envia ao
 * cliente e o ResponseEmitter.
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
     * @param array<string, string> $extraHeaders
     */
    private function __construct(
        private readonly HttpStatus $status,
        private readonly array $data,
        private readonly array $extraHeaders = [],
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

    /**
     * Resposta sem corpo (204), como a do preflight de CORS.
     */
    public static function noContent(): self
    {
        return new self(HttpStatus::NoContent, []);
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

    /**
     * Devolve uma COPIA da resposta com um cabecalho a mais. O objeto
     * original nao e alterado (imutabilidade).
     *
     * Atencao: nunca use texto vindo do usuario no nome ou no valor.
     */
    public function withHeader(string $name, string $value): self
    {
        return new self($this->status, $this->data, [...$this->extraHeaders, $name => $value]);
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
        return array_merge(
            ['Content-Type' => 'application/json; charset=utf-8'],
            self::SECURITY_HEADERS,
            $this->extraHeaders,
        );
    }

    public function toJson(): string
    {
        // Uma resposta 204 nao pode ter corpo.
        if ($this->status === HttpStatus::NoContent) {
            return '';
        }

        return json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}