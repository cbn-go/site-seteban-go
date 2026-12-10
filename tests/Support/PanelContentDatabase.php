<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;

/**
 * Esquema mínimo das tabelas de conteúdo do painel (portal-cbngo-admin #145–#151)
 * em SQLite, com dados de exemplo, para testar a leitura do site sem MySQL.
 */
final class PanelContentDatabase
{
    public static function create(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('CREATE TABLE seteban_conteudo_versao (id INTEGER PRIMARY KEY, versao INTEGER NOT NULL)');
        $pdo->exec('CREATE TABLE seteban_unidades (
            id INTEGER PRIMARY KEY, slug TEXT, nome TEXT, tipo TEXT, vinculada_a TEXT, igreja TEXT,
            logradouro TEXT, bairro TEXT, cidade TEXT, uf TEXT, cep TEXT, direcao TEXT,
            telefone TEXT, whatsapp TEXT, email TEXT,
            foto_caminho TEXT, foto_original TEXT, foto_alt TEXT, foto_largura INTEGER, foto_altura INTEGER,
            ordem INTEGER, ativa INTEGER)');
        $pdo->exec('CREATE TABLE seteban_horarios (
            id INTEGER PRIMARY KEY, unidade_id INTEGER, tipo TEXT, dias_semana TEXT,
            hora_inicio TEXT, hora_fim TEXT, observacao TEXT, ordem INTEGER)');
        $pdo->exec('CREATE TABLE seteban_cursos (
            id INTEGER PRIMARY KEY, slug TEXT, nome TEXT, tipo TEXT, modalidade TEXT, duracao TEXT,
            carga_horaria_total INTEGER, objetivo TEXT, publico TEXT, requisitos_admissao TEXT,
            inclui_projeto_final INTEGER, ordem INTEGER, ativo INTEGER, exibir_valores_site INTEGER)');
        $pdo->exec('CREATE TABLE seteban_curso_unidade (curso_id INTEGER, unidade_id INTEGER)');
        $pdo->exec('CREATE TABLE seteban_disciplinas (
            id INTEGER PRIMARY KEY, curso_id INTEGER, semestre INTEGER, ordem INTEGER, nome TEXT,
            tipo TEXT, carga_horaria INTEGER, ementa TEXT)');
        $pdo->exec('CREATE TABLE seteban_valores (
            id INTEGER PRIMARY KEY, curso_id INTEGER, unidade_id INTEGER, descricao TEXT,
            valor_centavos INTEGER, parcelas INTEGER, observacao TEXT,
            vigencia_inicio TEXT, vigencia_fim TEXT, ordem INTEGER)');
        $pdo->exec('CREATE TABLE seteban_contato (
            id INTEGER PRIMARY KEY, whatsapp_e164 TEXT, telefone_fixo TEXT, email_secretaria TEXT,
            email_inscricoes TEXT, email_contato TEXT, horario_atendimento TEXT,
            instagram_url TEXT, facebook_url TEXT, youtube_url TEXT, portal_aluno_url TEXT)');

        $pdo->exec('CREATE TABLE seteban_categorias_blog (id INTEGER PRIMARY KEY, nome TEXT, slug TEXT, ordem INTEGER)');
        $pdo->exec('CREATE TABLE seteban_posts (
            id INTEGER PRIMARY KEY, categoria_id INTEGER, titulo TEXT, slug TEXT, resumo TEXT, corpo TEXT,
            capa_caminho TEXT, capa_original TEXT, capa_alt TEXT, capa_largura INTEGER, capa_altura INTEGER,
            autor_nome TEXT, status TEXT, publicado_em TEXT, primeira_publicacao_em TEXT,
            seo_titulo TEXT, seo_descricao TEXT, destaque_home INTEGER, created_at TEXT, updated_at TEXT)');
        $pdo->exec('CREATE TABLE seteban_posts_redirecionamentos (id INTEGER PRIMARY KEY, post_id INTEGER, slug_antigo TEXT, created_at TEXT)');

        $pdo->exec('INSERT INTO seteban_conteudo_versao (id, versao) VALUES (1, 7)');

        $unit = $pdo->prepare('INSERT INTO seteban_unidades
            (id, slug, nome, tipo, igreja, logradouro, bairro, cidade, uf, cep, direcao, whatsapp, email, foto_caminho, foto_alt, foto_largura, foto_altura, ordem, ativa)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $unit->execute([1, 'sede', 'Sede — Goiânia', 'sede', 'IV Igreja Batista em Goiânia', 'Av. Independência, nº 4565', 'Setor Central', 'Goiânia', 'GO', '74045-010', 'Pr. Lucas', '(62) 98163-1570', 'secretaria@exemplo.org', 'unidades/sede.webp', 'Fachada da sede', 1200, 900, 1, 1]);
        $unit->execute([2, 'anapolis', 'Extensão Anápolis', 'extensao', null, 'Av. Presidente Kennedy, nº 39', 'Maracanã', 'Anápolis', 'GO', '75040-040', 'Pr. Jesus', null, null, null, null, null, null, 2, 1]);
        $unit->execute([3, 'antiga', 'Extensão Antiga', 'extensao', null, 'Rua X', null, 'Goiás', 'GO', null, null, null, null, null, null, null, null, 3, 0]);

        $slot = $pdo->prepare('INSERT INTO seteban_horarios (unidade_id, tipo, dias_semana, hora_inicio, hora_fim, observacao, ordem) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $slot->execute([1, 'aula', '["seg","ter","qui"]', '19:30', '20:50', null, 1]);
        $slot->execute([1, 'aula', '["seg","ter","qui"]', '21:00', '22:20', null, 2]);
        $slot->execute([1, 'atendimento', '["seg","ter","qui"]', '19:00', '22:00', 'exceto feriados', 1]);

        $pdo->exec("INSERT INTO seteban_cursos (id, slug, nome, tipo, modalidade, duracao, carga_horaria_total, objetivo, publico, requisitos_admissao, inclui_projeto_final, ordem, ativo, exibir_valores_site)
            VALUES (1, 'bacharel-livre-em-teologia', 'Bacharel Livre em Teologia', 'Bacharelado Livre', 'Presencial', '4 anos', 2400, 'Formar obreiros.', '[\"Vocacionados\",\"Líderes\"]', null, 1, 1, 1, 1)");
        $pdo->exec("INSERT INTO seteban_cursos (id, slug, nome, modalidade, publico, inclui_projeto_final, ordem, ativo, exibir_valores_site)
            VALUES (2, 'curso-inativo', 'Curso Inativo', 'Presencial', null, 0, 2, 0, 0)");
        $pdo->exec('INSERT INTO seteban_curso_unidade (curso_id, unidade_id) VALUES (1, 2), (1, 1), (1, 3)');

        $subject = $pdo->prepare('INSERT INTO seteban_disciplinas (curso_id, semestre, ordem, nome, tipo, carga_horaria, ementa) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $subject->execute([1, 2, 1, 'Teologia Sistemática', 'disciplina', 60, null]);
        $subject->execute([1, 1, 2, 'Hermenêutica', 'disciplina', 40, 'Princípios de interpretação.']);
        $subject->execute([1, 1, 1, 'Português', 'disciplina', 40, '']);
        $subject->execute([1, null, 99, 'Projeto Final', 'projeto-final', null, null]);

        $price = $pdo->prepare('INSERT INTO seteban_valores (id, curso_id, unidade_id, descricao, valor_centavos, parcelas, observacao, vigencia_inicio, vigencia_fim, ordem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $price->execute([1, 1, null, 'Matrícula', 15000, null, null, '2026-01-01', null, 1]);
        $price->execute([2, 1, null, 'Mensalidade', 32000, 12, 'Pagamento até o dia 10', '2026-01-01', null, 2]);
        $price->execute([3, 1, 2, 'Mensalidade', 28000, 12, null, '2026-01-01', null, 2]);
        $price->execute([4, 1, null, 'Material', 5000, null, null, '2027-06-01', null, 3]);
        $price->execute([5, 1, null, 'Taxa antiga', 1000, null, null, '2025-01-01', '2026-06-30', 4]);

        $pdo->exec("INSERT INTO seteban_contato VALUES (1, '+5562999998888', '(62) 3333-4444', 'secretaria@painel.org', 'inscricoes@painel.org', 'contato@painel.org', 'Seg a qui, 19h–22h', 'https://www.instagram.com/painel', 'https://www.facebook.com/painel', 'https://www.youtube.com/@painel', 'https://portal.exemplo.org/')");

        self::seedBlog($pdo);

        return $pdo;
    }

    /**
     * Postagens de exemplo: 2 publicadas, 1 agendada já vencida (visível), 1 agendada
     * para o futuro e 1 rascunho (ambas invisíveis), mais slugs antigos.
     */
    private static function seedBlog(PDO $pdo): void
    {
        $category = $pdo->prepare('INSERT INTO seteban_categorias_blog (id, nome, slug, ordem) VALUES (?, ?, ?, ?)');
        $category->execute([1, 'Avisos', 'avisos', 1]);
        $category->execute([2, 'Eventos', 'eventos', 2]);
        $category->execute([3, 'Artigos', 'artigos', 3]);
        $category->execute([4, 'Formaturas', 'formaturas', 4]);

        $post = $pdo->prepare('INSERT INTO seteban_posts
            (id, categoria_id, titulo, slug, resumo, corpo, capa_caminho, capa_alt, capa_largura, capa_altura,
             autor_nome, status, publicado_em, seo_titulo, seo_descricao, destaque_home, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $post->execute([1, 2, 'Aula inaugural de 2027', 'aula-inaugural-2027', 'A aula inaugural abre o ano letivo na sede.',
            '<h1>Programação</h1><p>Culto às 19h30.<script>alert(1)</script></p><p><a href="javascript:alert(1)" onclick="x()">link</a></p>',
            'blog/aula-inaugural.webp', 'Alunos no auditório da sede', 1600, 900,
            'Pr. Lucas', 'publicado', '2026-11-20 10:00:00', null, null, 0, '2026-11-21 08:30:00']);
        $post->execute([2, 4, 'Formatura da turma 2026', 'formatura-2026', null,
            '<p>A cerimônia de formatura reuniu alunos, famílias e igrejas de todo o estado de Goiás.</p>',
            null, null, null, null, 'Secretaria', 'agendado', '2026-12-01 19:00:00', null, null, 1, '2026-11-30 12:00:00']);
        $post->execute([3, 2, 'Retiro de 2099', 'retiro-2099', 'Ainda não.', '<p>Futuro.</p>',
            null, null, null, null, 'Secretaria', 'agendado', '2099-01-01 08:00:00', null, null, 1, '2026-12-01 12:00:00']);
        $post->execute([4, 1, 'Rascunho secreto', 'rascunho-secreto', 'Não publicar.', '<p>Rascunho.</p>',
            null, null, null, null, 'Secretaria', 'rascunho', null, null, null, 0, '2026-12-02 12:00:00']);
        $post->execute([5, 1, 'Boas-vindas aos novos alunos', 'boas-vindas', 'Recado da direção.', '<p>Sejam bem-vindos!</p>',
            null, null, null, null, 'Pr. Lucas', 'publicado', '2026-10-01 09:00:00', 'Boas-vindas 2026', 'Mensagem da direção aos novos alunos do SETEBAN-GO.', 0, '2026-10-01 09:00:00']);

        $pdo->exec("INSERT INTO seteban_posts_redirecionamentos (post_id, slug_antigo) VALUES (1, 'aula-inaugural'), (4, 'rascunho-antigo')");
    }
}
