<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

use Throwable;

/**
 * Registra falhas de leitura do conteúdo do painel sem expor credenciais.
 */
final class ContentSourceLogger
{
    public function __construct(
        private readonly string $logFilePath,
    ) {
    }

    public function warning(string $event, string $message, ?Throwable $error = null): void
    {
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        $detail = $message;
        if ($error !== null) {
            $detail .= sprintf(' | %s (código %s): %s', $error::class, (string) $error->getCode(), $error->getMessage());
        }
        // Mensagens de driver podem citar usuário/host; não registramos senhas nem DSN completos.
        $detail = preg_replace("/'[^']*'@'[^']*'/", "'[redacted]'@'[redacted]'", $detail) ?? $detail;

        $entry = sprintf("[%s] %s %s\n", date('c'), $event, str_replace(["\r", "\n"], ' ', $detail));
        @file_put_contents($this->logFilePath, $entry, FILE_APPEND | LOCK_EX);
    }
}
