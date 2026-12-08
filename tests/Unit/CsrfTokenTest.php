<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Security\ArraySessionStore;
use Seteban\Security\CsrfToken;

final class CsrfTokenTest extends TestCase
{
    public function testGeneratesPersistent64HexCharTokenAndVerifiesCorrectly(): void
    {
        $session = new ArraySessionStore();
        $csrf = new CsrfToken($session);

        $token = $csrf->token();
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertSame($token, $csrf->token());

        self::assertTrue($csrf->verify($token));
        self::assertFalse($csrf->verify('token-invalido'));
        self::assertFalse($csrf->verify(''));
        self::assertFalse($csrf->verify(null));
    }

    public function testRotateInvalidatesPreviousToken(): void
    {
        $session = new ArraySessionStore();
        $csrf = new CsrfToken($session);

        $first = $csrf->token();
        $second = $csrf->rotate();

        self::assertNotSame($first, $second);
        self::assertFalse($csrf->verify($first));
        self::assertTrue($csrf->verify($second));
    }
}
