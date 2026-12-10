<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

/**
 * Origem dos dados editáveis do site (unidades, cursos, contato e blog), sempre no
 * formato dos JSON de `content/dados/` para que as views não mudem (#35).
 */
interface ContentSourceInterface
{
    /** @return list<array<string, mixed>> */
    public function units(): array;

    /** @return list<array<string, mixed>> */
    public function courses(): array;

    /**
     * Contato institucional cadastrado no painel (linha única de `seteban_contato`).
     * `null` quando a fonte não tem esse dado (arquivos do repositório).
     *
     * @return array<string, mixed>|null
     */
    public function contact(): ?array;

    /**
     * Blog (#36): `categorias`, `posts` (publicados e agendados; a data do agendamento
     * é conferida pelo `BlogRepository`) e `redirecionamentos` (slug antigo => atual).
     * Listas vazias quando a fonte não tem blog.
     *
     * @return array{categorias: list<array{slug: string, nome: string}>, posts: list<array<string, mixed>>, redirecionamentos: array<string, string>}
     */
    public function blog(): array;

    /**
     * Postagem em qualquer status, lida direto da origem (sem cache), para a
     * pré-visualização assinada do painel. `null` se não existir ou não houver banco.
     *
     * @return array<string, mixed>|null
     */
    public function blogPreview(int $id): ?array;

    /** Indica se os dados vieram do painel (banco ou cache dele). */
    public function isFromPanel(): bool;
}
