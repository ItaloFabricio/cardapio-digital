<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Presentation\Response\HttpStatus;
use App\Presentation\Response\JsonResponse;

$success = JsonResponse::ok(['status' => 'ok']);
$error = JsonResponse::error(HttpStatus::NotFound, 'Recurso não encontrado.');
$validation = JsonResponse::validationFailed('Dados inválidos.', ['code' => 'obrigatório']);

echo "Cabeçalhos de uma resposta de sucesso:\n";

foreach ($success->headers() as $name => $value) {
    echo "   {$name}: {$value}\n";
}

$required = [
    'Content-Type',
    'X-Content-Type-Options',
    'X-Frame-Options',
    'Content-Security-Policy',
    'Referrer-Policy',
    'Cache-Control',
];

$missing = array_diff($required, array_keys($success->headers()));

echo "\nTodos os cabeçalhos esperados estão presentes? " . ($missing === [] ? 'SIM' : 'NÃO: faltam ' . implode(', ', $missing)) . "\n";

$sameForErrors = $success->headers() === $error->headers()
    && $success->headers() === $validation->headers();

echo 'Respostas de erro (404 e 422) têm os mesmos cabeçalhos? ' . ($sameForErrors ? 'SIM' : 'NÃO') . "\n";