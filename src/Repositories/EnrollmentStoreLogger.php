<?php

declare(strict_types=1);

namespace Seteban\Repositories;

/**
 * Registra falhas de persistência sem dados pessoais do candidato (LGPD).
 */
final class EnrollmentStoreLogger
{
    public function __construct(
        private readonly string $logFilePath,
    ) {
    }

    public function logFailure(EnrollmentStoreException $exception): void
    {
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        $previous = $exception->getPrevious();
        $detail = $previous !== null
            ? sprintf('%s: %s', $previous::class, $previous->getMessage())
            : $exception->getMessage();

        // Remove possíveis e-mails / telefones que possam vir em mensagens de driver.
        $safeDetail = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[redacted-email]', $detail) ?? $detail;
        $safeDetail = preg_replace('/\b\d{10,13}\b/', '[redacted-digits]', $safeDetail) ?? $safeDetail;

        $entry = sprintf(
            "[%s] enrollment_store_failed code=%s detail=%s\n",
            date('c'),
            (string) $exception->getCode(),
            str_replace(["\r", "\n"], ' ', $safeDetail),
        );

        @file_put_contents($this->logFilePath, $entry, FILE_APPEND | LOCK_EX);
    }
}
