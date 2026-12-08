<?php

declare(strict_types=1);

namespace Seteban\Repositories;

interface EnrollmentRepositoryInterface
{
    /**
     * Persiste uma pré-inscrição já validada (somente INSERT).
     *
     * @param array<string, string> $validated
     *
     * @throws EnrollmentStoreException
     */
    public function store(array $validated): void;
}
