<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use App\Domain\ValueObject\Money;

/**
 * Valida o FORMATO e os LIMITES do corpo de POST /coupons/simulate.
 *
 * Regras de negocio (o cupom existe? esta valido?) pertencem ao
 * ApplyCouponService. O total informado so serve para SIMULAR o
 * desconto: nada e gravado a partir dele.
 */
final class ApplyCouponRequest
{
    private const MAX_CODE_LENGTH = 50;

    /** Maior total aceito na simulacao: R$ 1.000.000,00, em centavos. */
    private const MAX_TOTAL_CENTS = 100_000_000;

    private function __construct(
        private readonly string $code,
        private readonly Money $orderTotal,
    ) {
    }

    /**
     * @param array<mixed> $body
     *
     * @throws ValidationException
     */
    public static function fromBody(array $body): self
    {
        $errors = [];

        $code = $body['code'] ?? null;

        if (!is_string($code) || trim($code) === '' || strlen(trim($code)) > self::MAX_CODE_LENGTH) {
            $errors['code'] = sprintf(
                'deve ser um texto não vazio de até %d caracteres.',
                self::MAX_CODE_LENGTH,
            );
        }

        $total = $body['orderTotalCents'] ?? null;

        if (!is_int($total) || $total < 1 || $total > self::MAX_TOTAL_CENTS) {
            $errors['orderTotalCents'] = sprintf(
                'deve ser um número inteiro entre 1 e %d (em centavos).',
                self::MAX_TOTAL_CENTS,
            );
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return new self(trim($code), Money::fromCents($total));
    }

    public function code(): string
    {
        return $this->code;
    }

    public function orderTotal(): Money
    {
        return $this->orderTotal;
    }
}