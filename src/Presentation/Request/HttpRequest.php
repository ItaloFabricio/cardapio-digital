<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use JsonException;

/**
 * Representa uma requisicao HTTP: metodo, caminho e corpo JSON ja decodificado.
 *
 * Recebe tudo por parametro, sem tocar em variaveis globais, e por
 * isso pode ser testada sem um servidor. Quem le as globais do PHP e o
 * ponto de entrada (public/index.php).
 */
final class HttpRequest
{
    /**
     * Tamanho maximo do corpo, em bytes (64 KB). O ponto de entrada usa
     * este mesmo valor para nao ler mais que o necessario.
     */
    public const MAX_BODY_BYTES = 65_536;

    /**
     * Profundidade maxima de aninhamento do JSON. Os corpos desta API
     * tem no maximo 3 niveis.
     */
    private const MAX_JSON_DEPTH = 8;

    /**
     * @param array<mixed> $body
     */
    private function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $body,
    ) {
    }

    public static function fromRaw(string $method, string $uri, string $rawBody): self
    {
        return new self(
            strtoupper($method),
            parse_url($uri, PHP_URL_PATH) ?: '/',
            self::decodeBody($rawBody),
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array<mixed>
     */
    public function body(): array
    {
        return $this->body;
    }

    /**
     * @return array<mixed>
     */
    private static function decodeBody(string $rawBody): array
    {
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            throw RequestBodyTooLargeException::exceeding(self::MAX_BODY_BYTES);
        }

        if (trim($rawBody) === '') {
            return [];
        }

        try {
            $decoded = json_decode(
                $rawBody,
                associative: true,
                depth: self::MAX_JSON_DEPTH,
                flags: JSON_THROW_ON_ERROR,
            );
        } catch (JsonException) {
            throw InvalidRequestBodyException::malformedJson();
        }

        if (!is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
            throw InvalidRequestBodyException::notAnObject();
        }

        return $decoded;
    }
}