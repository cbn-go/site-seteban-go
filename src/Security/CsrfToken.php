<?php

declare(strict_types=1);

namespace Seteban\Security;

final class CsrfToken
{
    private const SESSION_KEY = '_seteban_csrf_token';

    public function __construct(
        private readonly SessionStoreInterface $session,
    ) {
    }

    public function token(): string
    {
        $existing = $this->session->get(self::SESSION_KEY);
        if (is_string($existing) && preg_match('/^[a-f0-9]{64}$/', $existing) === 1) {
            return $existing;
        }

        return $this->rotate();
    }

    public function verify(?string $submitted): bool
    {
        if ($submitted === null || $submitted === '') {
            return false;
        }

        $expected = $this->session->get(self::SESSION_KEY);
        if (!is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, $submitted);
    }

    public function rotate(): string
    {
        $fresh = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $fresh);

        return $fresh;
    }
}
