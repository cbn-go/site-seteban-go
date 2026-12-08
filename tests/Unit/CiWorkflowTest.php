<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CiWorkflowTest extends TestCase
{
    public function testWorkflowExistsCoversQualityAndHostingerDeployWithoutHardcodedSecrets(): void
    {
        $workflowPath = dirname(__DIR__, 2) . '/.github/workflows/ci.yml';
        self::assertFileExists($workflowPath);

        $yaml = file_get_contents($workflowPath);
        self::assertIsString($yaml);

        // Estrutura e etapas obrigatórias
        self::assertStringContainsString('quality:', $yaml);
        self::assertStringContainsString('deploy:', $yaml);
        self::assertStringContainsString('needs: quality', $yaml);
        self::assertStringContainsString('composer install --no-dev --optimize-autoloader', $yaml);
        self::assertStringContainsString('npm run build', $yaml);
        self::assertStringContainsString('vendor/bin/phpunit', $yaml);
        self::assertStringContainsString('scripts/check-contrast.mjs', $yaml);
        self::assertStringContainsString('scripts/check-content.py', $yaml);

        // Deploy seguro via SSH + rsync preservando .env
        self::assertStringContainsString('secrets.HOSTINGER_SSH_KEY', $yaml);
        self::assertStringContainsString('secrets.HOSTINGER_HOST', $yaml);
        self::assertStringContainsString('secrets.HOSTINGER_PORT', $yaml);
        self::assertStringContainsString('secrets.HOSTINGER_USER', $yaml);
        self::assertStringContainsString("--exclude '.env'", $yaml);
        self::assertStringContainsString('public_html/', $yaml);
        self::assertStringContainsString('/health', $yaml);

        // Nenhuma credencial ou IP hardcoded no workflow
        self::assertStringNotContainsString('82.180.153.107', $yaml);
        self::assertStringNotContainsString('BEGIN OPENSSH PRIVATE KEY', $yaml);
        self::assertStringNotContainsString('BEGIN RSA PRIVATE KEY', $yaml);
    }
}
