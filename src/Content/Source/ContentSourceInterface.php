<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

/**
 * Origem dos dados editáveis do site (unidades, cursos e contato), sempre no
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

    /** Indica se os dados vieram do painel (banco ou cache dele). */
    public function isFromPanel(): bool;
}
