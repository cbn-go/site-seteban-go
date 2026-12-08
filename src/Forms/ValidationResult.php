<?php

declare(strict_types=1);

namespace Seteban\Forms;

final readonly class ValidationResult
{
    /**
     * @param array<string, string> $data
     * @param array<string, string> $errors
     */
    public function __construct(
        public bool $valid,
        public array $data,
        public array $errors = [],
        public bool $isSpam = false,
    ) {
    }
}
