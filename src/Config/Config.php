<?php

declare(strict_types=1);

namespace Seteban\Config;

use InvalidArgumentException;

final class Config
{
    /** @param array<string, mixed> $items */
    public function __construct(
        private readonly array $items = [],
    ) {
    }

    public static function fromDirectory(string $configDir): self
    {
        if (!is_dir($configDir)) {
            throw new InvalidArgumentException("Diretório de configuração não encontrado: {$configDir}");
        }

        $files = glob(rtrim($configDir, '/\\') . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        $items = [];
        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $loaded = require $file;
            if (is_array($loaded)) {
                $items[$name] = $loaded;
            }
        }

        return new self($items);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return $default;
        }

        $segments = explode('.', $key);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    public function has(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        $segments = explode('.', $key);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return false;
            }
            $current = $current[$segment];
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->items;
    }
}
