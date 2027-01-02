<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Config\EnvironmentLoader;
use App\Infrastructure\Migration\MigrationRunner;
use App\Infrastructure\Persistence\Connection\ConnectionFactory;

(new EnvironmentLoader())->load(dirname(__DIR__) . '/.env');

$runner = new MigrationRunner(
    ConnectionFactory::fromEnvironment()->connect(),
    dirname(__DIR__) . '/src/Infrastructure/Migration',
);

$pending = $runner->pending();

if ($pending === []) {
    echo "O banco já está atualizado: nenhuma migration pendente.\n";
    exit(0);
}

foreach ($pending as $name) {
    echo "Executando: {$name} ... ";

    try {
        $runner->apply($name);
        echo "OK\n";
    } catch (Throwable $exception) {
        // Este script roda no SEU terminal, nao e uma resposta HTTP:
        // aqui o detalhe tecnico e exatamente o que voce precisa ver.
        echo "FALHOU\n";
        echo 'Erro: ' . $exception->getMessage() . "\n";
        exit(1);
    }
}

echo "\nTodas as migrations pendentes foram executadas com sucesso.\n";
