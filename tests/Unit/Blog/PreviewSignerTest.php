<?php

declare(strict_types=1);

namespace Tests\Unit\Blog;

use PHPUnit\Framework\TestCase;
use Seteban\Content\Blog\PreviewSigner;

final class PreviewSignerTest extends TestCase
{
    public function testAcceptsTheSameSignatureAsThePanel(): void
    {
        $signer = new PreviewSigner('segredo-compartilhado');
        // Mesma fórmula do SetebanPostPreviewSigner do painel.
        $signature = hash_hmac('sha256', '4|rascunho-secreto|2000', 'segredo-compartilhado');

        self::assertTrue($signer->isValid(4, 'rascunho-secreto', 2000, $signature, 1999));
        self::assertTrue($signer->isValid(4, 'rascunho-secreto', 2000, strtoupper($signature), 2000));
    }

    public function testRejectsExpiredTamperedAndUnconfigured(): void
    {
        $signer = new PreviewSigner('segredo-compartilhado');
        $signature = $signer->sign(4, 'rascunho-secreto', 2000);

        self::assertFalse($signer->isValid(4, 'rascunho-secreto', 2000, $signature, 2001), 'Expirado');
        self::assertFalse($signer->isValid(5, 'rascunho-secreto', 2000, $signature, 1000), 'Outro id');
        self::assertFalse($signer->isValid(4, 'outro-slug', 2000, $signature, 1000), 'Outro slug');
        self::assertFalse($signer->isValid(4, 'rascunho-secreto', 9999, $signature, 1000), 'Prazo alterado');
        self::assertFalse($signer->isValid(4, 'rascunho-secreto', 2000, '', 1000));

        $unconfigured = new PreviewSigner('');
        self::assertFalse($unconfigured->isValid(4, 'rascunho-secreto', 2000, hash_hmac('sha256', '4|rascunho-secreto|2000', ''), 1000));
    }
}
