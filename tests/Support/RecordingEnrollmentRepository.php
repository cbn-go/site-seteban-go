<?php

declare(strict_types=1);

namespace Tests\Support;

use Seteban\Repositories\EnrollmentRepositoryInterface;
use Seteban\Repositories\EnrollmentStoreException;

final class RecordingEnrollmentRepository implements EnrollmentRepositoryInterface
{
    /** @var list<array<string, string>> */
    public array $stored = [];

    public function __construct(
        private readonly bool $shouldFail = false,
        private readonly string $failureMessage = 'banco indisponivel',
    ) {
    }

    public function store(array $validated): void
    {
        if ($this->shouldFail) {
            throw new EnrollmentStoreException($this->failureMessage);
        }

        $this->stored[] = $validated;
    }
}
