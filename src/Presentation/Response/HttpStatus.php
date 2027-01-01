<?php

declare(strict_types=1);

namespace App\Presentation\Response;

/**
 * Codigos de status HTTP usados pela API.
 *
 * Uma lista fechada e nomeada evita numeros "magicos" (404, 422)
 * espalhados pelo codigo. Novos codigos entram quando forem necessarios.
 */
enum HttpStatus: int
{
    case Ok = 200;
    case Created = 201;
    case NoContent = 204;
    case BadRequest = 400;
    case NotFound = 404;
    case MethodNotAllowed = 405;
    case PayloadTooLarge = 413;
    case UnprocessableEntity = 422;
    case InternalServerError = 500;
}