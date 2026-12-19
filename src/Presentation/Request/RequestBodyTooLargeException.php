<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use RuntimeException;

/**
 * Lancada quando o corpo de uma requisicao excede o tamanho maximo aceito.
 *
 * Tem tipo proprio porque produz um status HTTP diferente das demais
 * falhas de corpo (413, e nao 400). A mensagem e escrita por nos, entao
 * pode ser exibida ao cliente com seguranca.
 */
final class RequestBodyTooLargeException extends RuntimeException
{
    public static function exceeding(int $maxBytes): self
    {
        return new self(sprintf(
            'O corpo da requisição excede o limite de %d KB.',
            intdiv($maxBytes, 1024),
        ));
    }
}