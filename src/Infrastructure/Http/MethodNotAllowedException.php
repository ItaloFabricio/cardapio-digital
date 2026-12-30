<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use RuntimeException;

/**
 * O caminho existe, mas nao para o metodo HTTP usado.
 *
 * Carrega os metodos aceitos, para a resposta 405 poder informa-los no
 * cabecalho Allow. A mensagem repete o caminho digitado pelo usuario, entao
 * serve apenas para registro interno: nunca deve ser exibida ao cliente.
 */
final class MethodNotAllowedException extends RuntimeException
{
    /**
     * @param list<string> $allowedMethods
     */
    private function __construct(string $message, private readonly array $allowedMethods)
    {
        parent::__construct($message);
    }

    /**
     * @param list<string> $allowedMethods
     */
    public static function forMethods(string $method, string $path, array $allowedMethods): self
    {
        return new self(
            sprintf('Metodo %s nao permitido para %s.', $method, $path),
            $allowedMethods,
        );
    }

    /**
     * @return list<string>
     */
    public function allowedMethods(): array
    {
        return $this->allowedMethods;
    }
}