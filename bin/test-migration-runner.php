<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Migration\MigrationRunner;

/*
 * Testa a LOGICA do MigrationRunner sem tocar no seu banco de verdade:
 * usa um banco SQLite que vive so na memoria e uma pasta temporaria com
 * migrations de mentira.
 */

if (!extension_loaded('pdo_sqlite')) {
    echo "Este teste usa SQLite em memória, mas a extensão pdo_sqlite não está ligada.\n";
    echo "No php.ini, remova o ';' da linha ;extension=pdo_sqlite e rode de novo.\n";
    exit(1);
}

$directory = sys_get_temp_dir() . '/migration-test-' . bin2hex(random_bytes(4));
mkdir($directory);

$write = static function (string $name, string $sql) use ($directory): void {
    file_put_contents($directory . '/' . $name, $sql);
};

$failures = 0;

$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? '   OK      ' : '   FALHOU  ') . $label . "\n";

    if (!$condition) {
        $failures++;
    }
};

try {
    // Criados fora de ordem de proposito: a ordem certa vem do NOME.
    $write('010_create_c.sql', 'CREATE TABLE c (id INTEGER PRIMARY KEY)');
    $write('002_create_b.sql', 'CREATE TABLE b (id INTEGER PRIMARY KEY)');
    $write('001_create_a.sql', 'CREATE TABLE a (id INTEGER PRIMARY KEY)');

    $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $runner = new MigrationRunner($pdo, $directory);

    $expected = ['001_create_a.sql', '002_create_b.sql', '010_create_c.sql'];

    echo "1) Banco novo: tudo está pendente, em ordem\n";
    $check('pendentes: ' . implode(', ', $runner->pending()), $runner->pending() === $expected);

    echo "\n2) Aplicando as duas primeiras\n";
    $runner->apply('001_create_a.sql');
    $runner->apply('002_create_b.sql');
    $check('sobra só a 010', $runner->pending() === ['010_create_c.sql']);

    echo "\n3) O controle fica no BANCO, não na memória do objeto\n";
    $otherRunner = new MigrationRunner($pdo, $directory);
    $check('outro objeto vê a mesma pendência', $otherRunner->pending() === ['010_create_c.sql']);

    echo "\n4) Aplicando a última: nada mais pendente\n";
    $runner->apply('010_create_c.sql');
    $check('lista de pendentes vazia', $runner->pending() === []);

    echo "\n5) Migration com erro NÃO é registrada\n";
    $write('011_broken.sql', 'CREATE TABL isto_nao_e_sql');

    try {
        $runner->apply('011_broken.sql');
        $check('deveria ter lançado exceção', false);
    } catch (PDOException) {
        $check('o erro do banco foi propagado', true);
    }

    $check('continua pendente', $runner->pending() === ['011_broken.sql']);

    echo "\n6) Recusas de segurança e de lógica\n";

    try {
        $runner->apply('../segredo.sql');
        $check('nome fora da pasta deveria ser recusado', false);
    } catch (InvalidArgumentException) {
        $check('nome que não existe na pasta é recusado', true);
    }

    try {
        $runner->apply('001_create_a.sql');
        $check('migration repetida deveria ser recusada', false);
    } catch (LogicException) {
        $check('migration já aplicada não roda de novo', true);
    }
} finally {
    foreach (glob($directory . '/*') ?: [] as $file) {
        unlink($file);
    }

    rmdir($directory);
}

echo "\n" . ($failures === 0 ? 'Todos os cenários passaram.' : "{$failures} cenário(s) falharam.") . "\n";
exit($failures === 0 ? 0 : 1);
