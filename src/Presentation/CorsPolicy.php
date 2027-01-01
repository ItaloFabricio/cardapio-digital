<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Presentation\Response\JsonResponse;
use InvalidArgumentException;

/**
 * Politica de CORS: decide QUAIS origens (sites) o navegador pode deixar
 * ler as respostas da API.
 *
 * Seguro por padrao: sem origens configuradas, o CORS fica desligado.
 * Nunca ecoa um valor recebido sem antes conferi-lo contra a lista.
 */
final class CorsPolicy
{
    private const ALLOWED_METHODS = 'GET, POST, OPTIONS';

    private const ALLOWED_HEADERS = 'Content-Type';

    /** Quanto tempo (em segundos) o navegador pode lembrar a resposta do preflight. */
    private const PREFLIGHT_MAX_AGE = '600';

    /** @var list<string> */
    private readonly array $allowedOrigins;

    /**
     * @param list<string> $allowedOrigins
     */
    public function __construct(array $allowedOrigins = [])
    {
        $normalized = [];

        foreach ($allowedOrigins as $origin) {
            // Uma origem nao termina com barra: "http://site.com/" nunca casaria.
            $origin = rtrim(trim($origin), '/');

            if ($origin === '') {
                continue;
            }

            if (str_contains($origin, '*')) {
                throw new InvalidArgumentException(
                    'O CORS não aceita "*": informe as origens exatas, separadas por vírgula.',
                );
            }

            $normalized[] = $origin;
        }

        $this->allowedOrigins = $normalized;
    }

    /**
     * Cria a politica a partir de um texto como "http://a.com,http://b.com".
     */
    public static function fromList(string $commaSeparated): self
    {
        return new self(explode(',', $commaSeparated));
    }

    /**
     * Resposta ao preflight (a pergunta "posso?" que o navegador faz antes
     * de certas requisicoes), ou null se a origem nao esta autorizada.
     */
    public function preflightResponse(?string $origin): ?JsonResponse
    {
        if (!$this->isAllowed($origin)) {
            return null;
        }

        return JsonResponse::noContent()
            ->withHeader('Access-Control-Allow-Origin', (string) $origin)
            ->withHeader('Access-Control-Allow-Methods', self::ALLOWED_METHODS)
            ->withHeader('Access-Control-Allow-Headers', self::ALLOWED_HEADERS)
            ->withHeader('Access-Control-Max-Age', self::PREFLIGHT_MAX_AGE)
            ->withHeader('Vary', 'Origin');
    }

    /**
     * Acrescenta os cabecalhos de CORS a uma resposta, se a origem for
     * autorizada. Sem Origin (curl, mesma origem), a resposta nao muda.
     */
    public function applyTo(JsonResponse $response, ?string $origin): JsonResponse
    {
        if ($origin === null) {
            return $response;
        }

        // A resposta depende da origem de quem pergunta: caches precisam saber.
        $response = $response->withHeader('Vary', 'Origin');

        if (!$this->isAllowed($origin)) {
            return $response;
        }

        return $response->withHeader('Access-Control-Allow-Origin', $origin);
    }

    private function isAllowed(?string $origin): bool
    {
        return $origin !== null && in_array($origin, $this->allowedOrigins, true);
    }
}