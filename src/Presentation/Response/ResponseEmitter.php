<?php

declare(strict_types=1);

namespace App\Presentation\Response;

/**
 * Envia um JsonResponse ao cliente.
 *
 * E o unico lugar do sistema que mexe nas funcoes de saida do PHP
 * (codigo de status, cabecalhos e corpo). Todo o resto trabalha com
 * objetos JsonResponse, sem enviar nada por conta propria.
 */
final class ResponseEmitter
{
    public function emit(JsonResponse $response): void
    {
        http_response_code($response->status()->value);

        // O PHP anuncia a propria versao por padrao. Nao queremos isso.
        header_remove('X-Powered-By');

        foreach ($response->headers() as $name => $value) {
            header($name . ': ' . $value);
        }

        echo $response->toJson();
    }
}