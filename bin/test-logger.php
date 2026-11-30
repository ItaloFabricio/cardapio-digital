<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Logging\FileLogger;

// Arquivo de log temporario, em uma pasta que ainda NAO existe:
// o logger a cria sozinho.
$path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cardapio-log-' . uniqid() . DIRECTORY_SEPARATOR . 'app.log';

$logger = new FileLogger($path);

// Mostra o que foi gravado (com recuo) e esvazia o arquivo para o proximo cenario.
$show = static function (string $path): void {
    echo preg_replace('/^/m', '   ', rtrim((string) file_get_contents($path))) . "\n\n";
    file_put_contents($path, '');
};

echo "1) Mensagem com marcadores {chave}\n";
$logger->info('Pedido {orderId} criado para o cliente {customer}', [
    'orderId' => 42,
    'customer' => 'Maria',
]);
$show($path);

echo "2) Erro com exceção anexada\n";
$logger->error('Falha ao gravar o pedido', [
    'exception' => new RuntimeException('senha do banco: 123'),
]);
$show($path);

echo "3) Tentativa de forjar uma linha de log (quebra de linha no valor)\n";
$logger->warning('Login falhou para {user}', [
    'user' => "admin\n[2099-01-01 00:00:00] CRITICAL: linha forjada",
]);
$show($path);

echo "4) Caminho impossível de gravar (não pode quebrar a aplicação)\n";
$brokenLogger = new FileLogger(__FILE__ . '/impossivel/app.log');
$brokenLogger->error('Isto não pode lançar exceção');
echo "   nenhuma exceção foi lançada\n";

unlink($path);
rmdir(dirname($path));