<?php

declare(strict_types=1);

namespace Seteban\Repositories;

final class NullEnrollmentRepository implements EnrollmentRepositoryInterface
{
    public function store(array $validated): void
    {
        // Persistência desligada (ENROLLMENT_STORE_ENABLED=false ou credenciais ausentes).
    }
}
