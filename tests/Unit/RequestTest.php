<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Http\Request;

final class RequestTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $originalServer;
    /** @var array<string, mixed> */
    private array $originalGet;
    /** @var array<string, mixed> */
    private array $originalPost;

    protected function setUp(): void
    {
        $this->originalServer = $_SERVER;
        $this->originalGet = $_GET;
        $this->originalPost = $_POST;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
        $_GET = $this->originalGet;
        $_POST = $this->originalPost;
    }

    public function testNormalizesPathTrailingSlashDuplicatesAndQueryStrings(): void
    {
        self::assertSame('/', (new Request('get', '/'))->path);
        self::assertSame('/', (new Request('GET', ''))->path);
        self::assertSame('/cursos', (new Request('GET', '/cursos/'))->path);
        self::assertSame('/o-seminario/historia', (new Request('GET', '//o-seminario///historia/'))->path);
        self::assertSame('/matriculas', (new Request('GET', '/matriculas?unidade=anapolis'))->path);
        self::assertSame('GET', (new Request('get', '/'))->method);
    }

    public function testWithParamsIsImmutableAndReturnsDefaultWhenMissing(): void
    {
        $original = new Request('GET', '/noticias/aula-inaugural', ['ref' => 'home']);
        $withParams = $original->withParams(['slug' => 'aula-inaugural']);

        self::assertNull($original->param('slug'));
        self::assertSame('aula-inaugural', $withParams->param('slug'));
        self::assertSame('padrao', $withParams->param('inexistente', 'padrao'));
        self::assertSame('home', $withParams->query('ref'));
        self::assertSame('default', $withParams->query('ausente', 'default'));
    }

    public function testFromGlobalsReadsServerAndQueryParams(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'get';
        $_SERVER['REQUEST_URI'] = '/matriculas/?unidade=sede';
        $_GET = ['unidade' => 'sede'];
        $_POST = [];

        $request = Request::fromGlobals();

        self::assertSame('GET', $request->method);
        self::assertSame('/matriculas', $request->path);
        self::assertSame('sede', $request->query('unidade'));
    }
}
