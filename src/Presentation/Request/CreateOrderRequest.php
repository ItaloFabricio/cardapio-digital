<?php

declare(strict_types=1);

namespace App\Presentation\Request;

use App\Application\DTO\CreateOrderInput;
use App\Application\DTO\CreateOrderItemInput;

/**
 * Valida o FORMATO e os LIMITES do corpo de POST /orders e o transforma
 * no DTO que o caso de uso espera.
 *
 * Regras de negocio (o produto existe? esta disponivel?) NAO sao
 * conferidas aqui: pertencem ao Domain e a Application.
 *
 * O corpo nao aceita customerId de proposito: o cliente nunca deve ser
 * informado por quem faz a requisicao (isso permitiria criar pedidos em
 * nome de outra pessoa). Ate existir autenticacao, todo pedido e de convidado.
 */
final class CreateOrderRequest
{
    /** Maximo de linhas (itens diferentes) em um pedido. */
    private const MAX_ITEMS = 50;

    /** Maximo de unidades de um mesmo item. */
    private const MAX_QUANTITY = 99;

    private function __construct(
        private readonly CreateOrderInput $input,
    ) {
    }

    /**
     * @param array<mixed> $body
     *
     * @throws ValidationException
     */
    public static function fromBody(array $body): self
    {
        $rawItems = $body['items'] ?? null;

        if (!is_array($rawItems) || $rawItems === [] || !array_is_list($rawItems)) {
            throw new ValidationException([
                'items' => 'deve ser uma lista com ao menos um item.',
            ]);
        }

        if (count($rawItems) > self::MAX_ITEMS) {
            throw new ValidationException([
                'items' => sprintf('deve ter no máximo %d itens.', self::MAX_ITEMS),
            ]);
        }

        $items = [];
        $errors = [];

        foreach ($rawItems as $index => $rawItem) {
            $itemErrors = self::validateItem($rawItem);

            foreach ($itemErrors as $field => $message) {
                $errors["items.{$index}.{$field}"] = $message;
            }

            if ($itemErrors === []) {
                $items[] = new CreateOrderItemInput(
                    (int) $rawItem['productId'],
                    (int) $rawItem['quantity'],
                );
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return new self(new CreateOrderInput(null, $items));
    }

    public function toInput(): CreateOrderInput
    {
        return $this->input;
    }

    /**
     * @return array<string, string>
     */
    private static function validateItem(mixed $rawItem): array
    {
        $item = is_array($rawItem) ? $rawItem : [];
        $errors = [];

        $productId = $item['productId'] ?? null;

        if (!is_int($productId) || $productId <= 0) {
            $errors['productId'] = 'deve ser um número inteiro positivo.';
        }

        $quantity = $item['quantity'] ?? null;

        if (!is_int($quantity) || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
            $errors['quantity'] = sprintf(
                'deve ser um número inteiro entre 1 e %d.',
                self::MAX_QUANTITY,
            );
        }

        return $errors;
    }
}