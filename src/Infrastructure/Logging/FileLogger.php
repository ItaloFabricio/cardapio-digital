<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Psr\Log\AbstractLogger;
use Stringable;
use Throwable;

/**
 * Logger no padrao PSR-3 que acrescenta uma entrada por linha a um arquivo.
 */
final class FileLogger extends AbstractLogger
{
    public function __construct(
        private readonly string $path,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $line = sprintf(
            '[%s] %s: %s',
            date('Y-m-d H:i:s'),
            strtoupper((string) $level),
            $this->interpolate((string) $message, $context),
        );

        $exception = $context['exception'] ?? null;

        if ($exception instanceof Throwable) {
            $line .= PHP_EOL . $exception;
        }

        $this->write($line . PHP_EOL);
    }

    /**
     * Troca os marcadores {chave} da mensagem pelos valores do contexto e
     * garante que o resultado cabe em uma unica linha.
     *
     * @param array<string, mixed> $context
     */
    private function interpolate(string $message, array $context): string
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            if ($value === null || is_scalar($value) || $value instanceof Stringable) {
                $replacements['{' . $key . '}'] = (string) $value;
            }
        }

        return str_replace(["\r", "\n"], ' ', strtr($message, $replacements));
    }

    private function write(string $content): void
    {
        if ($this->canWrite() && file_put_contents($this->path, $content, $this->writeFlags()) !== false) {
            return;
        }

        // Ultimo recurso: o log do proprio PHP, para a entrada nao se perder.
        error_log(rtrim($content));
    }

    private function canWrite(): bool
    {
        if ($this->isStream()) {
            return true;
        }

        $directory = dirname($this->path);

        // O @ silencia o aviso do PHP porque a falha e tratada logo abaixo.
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        return is_dir($directory) && is_writable($directory);
    }

    private function writeFlags(): int
    {
        // Travar o arquivo evita que duas requisicoes simultaneas misturem
        // suas linhas. Fluxos como php://stderr nao suportam trava.
        return $this->isStream() ? FILE_APPEND : FILE_APPEND | LOCK_EX;
    }

    private function isStream(): bool
    {
        return str_contains($this->path, '://');
    }
}