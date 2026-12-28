<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

use DateTimeImmutable;
use PDO;
use Seteban\Content\Blog\BlogHtmlSanitizer;
use Seteban\Content\ContentFormat;

/**
 * Lê as tabelas de conteúdo do painel (`portal-cbngo-admin`, issues #145–#150) e
 * devolve um snapshot no mesmo formato de `content/dados/*.json`.
 *
 * O usuário MySQL do site tem apenas SELECT nessas tabelas. As consultas usam
 * SQL portável (sem funções específicas do MySQL) para serem testáveis em SQLite.
 */
final class DatabaseContentReader
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $mediaBaseUrl,
        private readonly ?DateTimeImmutable $today = null,
        private readonly BlogHtmlSanitizer $sanitizer = new BlogHtmlSanitizer(),
    ) {
    }

    public function version(): int
    {
        $value = $this->pdo->query('SELECT versao FROM seteban_conteudo_versao WHERE id = 1')->fetchColumn();

        return $value === false ? 0 : (int) $value;
    }

    /**
     * @return array{versao: int, unidades: list<array<string, mixed>>, cursos: list<array<string, mixed>>, contato: array<string, mixed>|null, blog: array<string, mixed>}
     */
    public function snapshot(): array
    {
        $units = $this->fetchAll('SELECT * FROM seteban_unidades WHERE ativa = 1 ORDER BY ordem, id');
        $schedules = $this->groupBy(
            $this->fetchAll('SELECT * FROM seteban_horarios ORDER BY unidade_id, tipo, ordem, id'),
            'unidade_id'
        );

        $unitSlugById = [];
        $mappedUnits = [];
        foreach ($units as $row) {
            $unitSlugById[(int) $row['id']] = (string) $row['slug'];
            $mappedUnits[] = $this->mapUnit($row, $schedules[(int) $row['id']] ?? []);
        }

        return [
            'versao' => $this->version(),
            'unidades' => $mappedUnits,
            'cursos' => $this->courses($unitSlugById),
            'contato' => $this->contact(),
            'blog' => $this->blog(),
        ];
    }

    /**
     * Blog (#36): categorias, postagens publicadas ou agendadas (rascunho nunca entra)
     * e slugs antigos. A data de um agendamento é conferida a cada requisição pelo
     * `BlogRepository`, porque chegar a hora não muda a versão do conteúdo.
     *
     * @return array{categorias: list<array{slug: string, nome: string}>, posts: list<array<string, mixed>>, redirecionamentos: array<string, string>}
     */
    public function blog(): array
    {
        $categories = array_map(static fn (array $row): array => [
            'slug' => (string) $row['slug'],
            'nome' => (string) $row['nome'],
        ], $this->fetchAll('SELECT slug, nome FROM seteban_categorias_blog ORDER BY ordem, id'));

        $posts = array_map(
            fn (array $row): array => $this->mapPost($row),
            $this->fetchAll(self::POST_SELECT . " WHERE p.status IN ('publicado', 'agendado') AND p.publicado_em IS NOT NULL ORDER BY p.publicado_em DESC, p.id DESC")
        );

        $redirects = [];
        foreach ($this->fetchAll('SELECT r.slug_antigo, p.slug FROM seteban_posts_redirecionamentos r INNER JOIN seteban_posts p ON p.id = r.post_id') as $row) {
            $redirects[(string) $row['slug_antigo']] = (string) $row['slug'];
        }

        return ['categorias' => $categories, 'posts' => $posts, 'redirecionamentos' => $redirects];
    }

    /**
     * Postagem em qualquer status, só para a pré-visualização assinada (sem cache).
     *
     * @return array<string, mixed>|null
     */
    public function previewPost(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::POST_SELECT . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapPost($row) : null;
    }

    private const POST_SELECT = 'SELECT p.id, p.slug, p.titulo, p.resumo, p.corpo, p.capa_caminho, p.capa_alt, p.capa_largura, p.capa_altura,
            p.autor_nome, p.status, p.publicado_em, p.updated_at, p.seo_titulo, p.seo_descricao, p.destaque_home,
            c.slug AS categoria_slug, c.nome AS categoria_nome
        FROM seteban_posts p LEFT JOIN seteban_categorias_blog c ON c.id = p.categoria_id';

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapPost(array $row): array
    {
        $coverPath = $this->nullable($row['capa_caminho'] ?? null);
        $categorySlug = $this->nullable($row['categoria_slug'] ?? null);

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'titulo' => (string) $row['titulo'],
            'resumo' => $this->nullable($row['resumo'] ?? null),
            'corpo' => $this->sanitizer->sanitize((string) ($row['corpo'] ?? '')),
            'autor' => $this->nullable($row['autor_nome'] ?? null),
            'status' => (string) $row['status'],
            'publicado_em' => $this->isoDate($row['publicado_em'] ?? null),
            'atualizado_em' => $this->isoDate($row['updated_at'] ?? null) ?? $this->isoDate($row['publicado_em'] ?? null),
            'destaque' => (bool) ($row['destaque_home'] ?? false),
            'categoria' => $categorySlug !== null
                ? ['slug' => $categorySlug, 'nome' => (string) ($row['categoria_nome'] ?? $categorySlug)]
                : null,
            'capa' => $coverPath !== null ? [
                'src' => $this->publicMediaUrl($coverPath),
                'alt' => (string) ($row['capa_alt'] ?? ''),
                'largura' => $row['capa_largura'] !== null ? (int) $row['capa_largura'] : null,
                'altura' => $row['capa_altura'] !== null ? (int) $row['capa_altura'] : null,
            ] : null,
            'seo_titulo' => $this->nullable($row['seo_titulo'] ?? null),
            'seo_descricao' => $this->nullable($row['seo_descricao'] ?? null),
        ];
    }

    /** Data do painel (`Y-m-d H:i:s`, fuso do site) em ISO 8601 com deslocamento. */
    private function isoDate(mixed $value): ?string
    {
        $value = $this->nullable($value);
        if ($value === null) {
            return null;
        }
        try {
            return (new DateTimeImmutable($value))->format(DATE_ATOM);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $schedules
     * @return array<string, mixed>
     */
    private function mapUnit(array $row, array $schedules): array
    {
        $classes = [];
        $service = [];
        foreach ($schedules as $slot) {
            $days = $this->decodeList($slot['dias_semana'] ?? null);
            if ($days === []) {
                continue;
            }
            $start = (string) $slot['hora_inicio'];
            $end = (string) $slot['hora_fim'];
            $note = trim((string) ($slot['observacao'] ?? ''));

            if (($slot['tipo'] ?? 'aula') === 'atendimento') {
                $text = ContentFormat::dayList($days) . ', ' . ContentFormat::hour($start) . '–' . ContentFormat::hour($end);
                $service[] = $note !== '' ? "{$text} ({$note})" : $text;
                continue;
            }

            $item = ['dias' => $days, 'inicio' => $start, 'fim' => $end];
            if ($note !== '') {
                $item['observacao'] = $note;
            }
            $classes[] = $item;
        }

        $contacts = [
            'whatsapp' => $this->nullable($row['whatsapp'] ?? null),
            'telefone' => $this->nullable($row['telefone'] ?? null),
            'email' => $this->nullable($row['email'] ?? null),
            'atendimento' => $service !== [] ? implode(' | ', $service) : null,
        ];
        $hasContacts = array_filter($contacts, static fn ($v): bool => $v !== null) !== [];

        $photo = null;
        $photoPath = $this->nullable($row['foto_caminho'] ?? null);
        if ($photoPath !== null) {
            $photo = [
                'src' => $this->publicMediaUrl($photoPath),
                'alt' => (string) ($row['foto_alt'] ?? ''),
                'largura' => $row['foto_largura'] !== null ? (int) $row['foto_largura'] : null,
                'altura' => $row['foto_altura'] !== null ? (int) $row['foto_altura'] : null,
            ];
        }

        return [
            'slug' => (string) $row['slug'],
            'nome' => (string) $row['nome'],
            'tipo' => (string) ($row['tipo'] ?? 'extensao'),
            'igreja' => $this->nullable($row['igreja'] ?? null),
            'foto' => $photo,
            'endereco' => (string) ($row['logradouro'] ?? ''),
            'bairro' => $this->nullable($row['bairro'] ?? null),
            'cidade' => (string) ($row['cidade'] ?? ''),
            'uf' => (string) ($row['uf'] ?? 'GO'),
            'cep' => $this->nullable($row['cep'] ?? null),
            'direcao' => $this->nullable($row['direcao'] ?? null),
            'vinculada_a' => $this->nullable($row['vinculada_a'] ?? null),
            'contatos' => $hasContacts ? $contacts : null,
            'aulas' => $classes !== [] ? $classes : null,
        ];
    }

    /**
     * @param array<int, string> $unitSlugById
     * @return list<array<string, mixed>>
     */
    private function courses(array $unitSlugById): array
    {
        $courses = $this->fetchAll('SELECT * FROM seteban_cursos WHERE ativo = 1 ORDER BY ordem, id');
        $links = $this->groupBy($this->fetchAll('SELECT curso_id, unidade_id FROM seteban_curso_unidade'), 'curso_id');
        $subjects = $this->groupBy(
            $this->fetchAll('SELECT * FROM seteban_disciplinas ORDER BY curso_id, semestre, ordem, id'),
            'curso_id'
        );
        $prices = $this->groupBy($this->currentPrices(), 'curso_id');

        $result = [];
        foreach ($courses as $row) {
            $id = (int) $row['id'];

            $unitIds = [];
            foreach ($links[$id] ?? [] as $link) {
                $unitId = (int) $link['unidade_id'];
                if (isset($unitSlugById[$unitId])) {
                    $unitIds[] = $unitId;
                }
            }
            // Mantém a ordem de exibição das unidades.
            $unitIds = array_values(array_filter(array_keys($unitSlugById), static fn (int $u): bool => in_array($u, $unitIds, true)));

            $mappedSubjects = array_map(static fn (array $s): array => [
                'ordem' => (int) $s['ordem'],
                'nome' => (string) $s['nome'],
                'tipo' => (string) ($s['tipo'] ?? 'disciplina'),
                'semestre' => $s['semestre'] !== null ? (int) $s['semestre'] : null,
                'carga_horaria' => $s['carga_horaria'] !== null ? (int) $s['carga_horaria'] : null,
                'ementa' => ($s['ementa'] ?? '') !== '' ? (string) $s['ementa'] : null,
            ], $subjects[$id] ?? []);

            $result[] = [
                'slug' => (string) $row['slug'],
                'nome' => (string) $row['nome'],
                'tipo' => $this->nullable($row['tipo'] ?? null),
                'modalidade' => (string) ($row['modalidade'] ?? 'Presencial'),
                'pagina' => (string) $row['slug'] !== 'teologia-basica',
                'objetivo' => $this->nullable($row['objetivo'] ?? null),
                'publico' => $this->decodeList($row['publico'] ?? null),
                'total_disciplinas' => count(array_filter(
                    $mappedSubjects,
                    static fn (array $s): bool => $s['tipo'] !== 'projeto-final'
                )),
                'inclui_projeto_final' => (bool) ($row['inclui_projeto_final'] ?? false),
                'disciplinas' => $mappedSubjects,
                'duracao' => $this->nullable($row['duracao'] ?? null),
                'carga_horaria_total' => $row['carga_horaria_total'] !== null ? (int) $row['carga_horaria_total'] : null,
                'investimento' => (bool) ($row['exibir_valores_site'] ?? false)
                    ? $this->investment($prices[$id] ?? [], $unitIds, $unitSlugById)
                    : null,
                'requisitos_admissao' => $this->nullable($row['requisitos_admissao'] ?? null),
                'unidades' => array_map(static fn (int $u): string => $unitSlugById[$u], $unitIds),
            ];
        }

        return $result;
    }

    /** @return list<array<string, mixed>> */
    private function currentPrices(): array
    {
        $today = ($this->today ?? new DateTimeImmutable('today'))->format('Y-m-d');
        $stmt = $this->pdo->prepare(
            'SELECT * FROM seteban_valores
             WHERE vigencia_inicio <= :hoje AND (vigencia_fim IS NULL OR vigencia_fim >= :hoje2)
             ORDER BY curso_id, vigencia_inicio DESC, ordem, id'
        );
        $stmt->execute(['hoje' => $today, 'hoje2' => $today]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Regra de `SetebanCurso::valoresVigentesParaSite` do painel: o mais recente por
     * descrição vence e o valor da unidade substitui o geral com a mesma descrição.
     *
     * @param list<array<string, mixed>> $prices
     * @param list<int> $unitIds
     * @param array<int, string> $unitSlugById
     * @return array{geral: list<array<string, mixed>>, por_unidade: array<string, list<array<string, mixed>>>}|null
     */
    private function investment(array $prices, array $unitIds, array $unitSlugById): ?array
    {
        $general = $this->resolvePrices($prices, null);
        $byUnit = [];
        foreach ($unitIds as $unitId) {
            $list = $this->resolvePrices($prices, $unitId);
            if ($list !== $general) {
                $byUnit[$unitSlugById[$unitId]] = $list;
            }
        }

        if ($general === [] && $byUnit === []) {
            return null;
        }

        return ['geral' => $general, 'por_unidade' => $byUnit];
    }

    /**
     * @param list<array<string, mixed>> $prices
     * @return list<array<string, mixed>>
     */
    private function resolvePrices(array $prices, ?int $unitId): array
    {
        /** @var array<string, array<string, mixed>> $resolved */
        $resolved = [];
        foreach ($prices as $price) {
            $priceUnit = $price['unidade_id'] !== null ? (int) $price['unidade_id'] : null;
            if ($priceUnit !== null && $priceUnit !== $unitId) {
                continue;
            }

            $key = mb_strtolower(trim((string) $price['descricao']));
            $current = $resolved[$key] ?? null;
            if ($current === null) {
                $resolved[$key] = $price;
            } elseif ($unitId !== null && $priceUnit === $unitId && $current['unidade_id'] === null) {
                $resolved[$key] = $price;
            }
        }

        $list = array_values($resolved);
        usort($list, static fn (array $a, array $b): int => [(int) $a['ordem'], (int) $a['id']] <=> [(int) $b['ordem'], (int) $b['id']]);

        return array_map(static fn (array $p): array => [
            'descricao' => (string) $p['descricao'],
            'valor_centavos' => (int) $p['valor_centavos'],
            'valor' => ContentFormat::brl((int) $p['valor_centavos']),
            'parcelas' => $p['parcelas'] !== null ? (int) $p['parcelas'] : null,
            'observacao' => ($p['observacao'] ?? '') !== '' ? (string) $p['observacao'] : null,
        ], $list);
    }

    /** @return array<string, mixed>|null */
    private function contact(): ?array
    {
        $row = $this->pdo->query('SELECT * FROM seteban_contato WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $keys = [
            'whatsapp_e164', 'telefone_fixo', 'email_secretaria', 'email_inscricoes', 'email_contato',
            'horario_atendimento', 'instagram_url', 'facebook_url', 'youtube_url', 'portal_aluno_url',
        ];
        $contact = [];
        foreach ($keys as $key) {
            $contact[$key] = $this->nullable($row[$key] ?? null);
        }

        return $contact;
    }

    /** @return list<array<string, mixed>> */
    private function fetchAll(string $sql): array
    {
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, list<array<string, mixed>>>
     */
    private function groupBy(array $rows, string $column): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row[$column]][] = $row;
        }

        return $grouped;
    }

    /** @return list<string> */
    private function decodeList(mixed $json): array
    {
        if (!is_string($json) || $json === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('strval', array_filter($decoded, 'is_scalar')));
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Caminhos do disco do painel (`unidades/sede.webp`) ganham a URL da mídia.
     * Caminhos do próprio site (`/img/fotos/...`) e URLs absolutas ficam como estão,
     * a mesma regra de `SetebanUnidade::fotoUrl()` no painel.
     */
    private function publicMediaUrl(string $path): string
    {
        if (str_starts_with($path, '/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return rtrim($this->mediaBaseUrl, '/') . '/' . ltrim($path, '/');
    }
}
