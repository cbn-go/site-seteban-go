<?php

declare(strict_types=1);

namespace Seteban\View;

final class Navigation
{
    /**
     * Itens de navegação principal alinhados ao protótipo aprovado pela diretoria (#7)
     * e ao sitemap oficial (#3).
     *
     * @return list<array{label: string, href: string}>
     */
    public static function primaryItems(): array
    {
        return [
            ['label' => 'Início', 'href' => '/'],
            ['label' => 'O Seminário', 'href' => '/o-seminario'],
            ['label' => 'Cursos', 'href' => '/cursos'],
            ['label' => 'Matrículas', 'href' => '/matriculas'],
            ['label' => 'Notícias', 'href' => '/noticias'],
            ['label' => 'Contato', 'href' => '/contato'],
        ];
    }

    /**
     * @return list<array{label: string, href: string, active: bool}>
     */
    public static function primaryItemsForPath(string $currentPath): array
    {
        $items = [];
        foreach (self::primaryItems() as $item) {
            $items[] = [
                'label' => $item['label'],
                'href' => $item['href'],
                'active' => self::isActive($currentPath, $item['href']),
            ];
        }

        return $items;
    }

    public static function isActive(string $currentPath, string $itemHref): bool
    {
        if ($itemHref === '/') {
            return $currentPath === '/';
        }

        return $currentPath === $itemHref || str_starts_with($currentPath, $itemHref . '/');
    }
}
