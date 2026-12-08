<?php

declare(strict_types=1);

namespace Seteban\Security;

final class NativeSessionStore implements SessionStoreInterface
{
    private bool $started = false;

    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();

        return array_key_exists($key, $_SESSION) ? $_SESSION[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->ensureStarted();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->ensureStarted();
        unset($_SESSION[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        $value = array_key_exists($key, $_SESSION) ? $_SESSION[$key] : $default;
        unset($_SESSION[$key]);

        return $value;
    }

    private function ensureStarted(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (PHP_SAPI === 'cli' || headers_sent()) {
            $_SESSION = $_SESSION ?? [];
            $this->started = true;
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === '443');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $this->started = true;
    }
}
