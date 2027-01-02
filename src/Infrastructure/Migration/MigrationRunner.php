<?php

declare(strict_types=1);

namespace App\Infrastructure\Migration;

use InvalidArgumentException;
use LogicException;
use PDO;
use RuntimeException;

/**
 * Executa as migrations (arquivos .sql) que ainda NAO foram aplicadas.
 *
 * O "caderno de controle" e a tabela schema_migrations: cada migration
 * aplicada ganha uma linha ali. Assim, cada arquivo roda UMA unica vez,
 * o que e indispensavel para migrations que ALTERAM tabelas (um
 * ALTER TABLE ADD COLUMN falharia se rodasse uma segunda vez).
 *
 * Atencao: no MySQL, comandos que mudam a estrutura (CREATE, ALTER) nao
 * podem ser desfeitos por transacao. Por isso cada migration deve conter
 * um unico comando, e uma migration que falha NAO e registrada.
 */
final class MigrationRunner
{
    private const TRACKING_TABLE_SQL = <<<'SQL'
        CREATE TABLE IF NOT EXISTS schema_migrations (
            name VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
        SQL;

    public function __construct(
        private readonly PDO $connection,
        private readonly string $migrationsPath,
    ) {
    }

    /**
     * Nomes das migrations ainda nao aplicadas, na ordem de execucao.
     *
     * @return list<string>
     */
    public function pending(): array
    {
        $this->ensureTrackingTable();

        $applied = $this->appliedNames();

        return array_values(array_filter(
            $this->availableNames(),
            static fn (string $name): bool => !in_array($name, $applied, true),
        ));
    }

    /**
     * Executa UMA migration e a registra como aplicada.
     */
    public function apply(string $name): void
    {
        $this->ensureTrackingTable();

        // So aceitamos nomes de arquivos que existem na pasta de migrations:
        // um texto como "../../segredo.sql" nunca chega a ser lido.
        if (!in_array($name, $this->availableNames(), true)) {
            throw new InvalidArgumentException('Migration desconhecida.');
        }

        if (in_array($name, $this->appliedNames(), true)) {
            throw new LogicException('Esta migration já foi aplicada.');
        }

        $sql = file_get_contents($this->migrationsPath . '/' . $name);

        if ($sql === false) {
            throw new RuntimeException('Não foi possível ler o arquivo da migration.');
        }

        $this->connection->exec($sql);

        // So chega aqui se o SQL acima funcionou: se falhar, a excecao
        // interrompe o metodo e a migration continua "pendente".
        $statement = $this->connection->prepare(
            'INSERT INTO schema_migrations (name) VALUES (:name)',
        );
        $statement->execute(['name' => $name]);
    }

    private function ensureTrackingTable(): void
    {
        $this->connection->exec(self::TRACKING_TABLE_SQL);
    }

    /**
     * @return list<string>
     */
    private function appliedNames(): array
    {
        $statement = $this->connection->query('SELECT name FROM schema_migrations');

        /** @var list<string> */
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @return list<string>
     */
    private function availableNames(): array
    {
        $files = glob($this->migrationsPath . '/*.sql');

        if ($files === false) {
            return [];
        }

        $names = array_map(basename(...), $files);

        // Os nomes comecam com um numero de 3 digitos (001, 002...):
        // a ordem alfabetica e a ordem de execucao.
        sort($names);

        return $names;
    }
}
