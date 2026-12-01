<?php
namespace App\Models;

/**
 * Seleções do carrossel da página inicial:
 *  - emAlta(): o que está mais movimentado no site (resenhas, leituras e respostas dos últimos 30 dias);
 *  - paraVoce(): conteúdos dos assuntos que a pessoa logada mais acompanha.
 * Cada item tem o mesmo formato, para o carrossel desenhar todos do mesmo jeito.
 */
class Destaques
{
    private const JANELA_DIAS = 30;

    /** @param int[] $idsArtigos artigos que a página já carrega (só esses abrem na janela de leitura) */
    public static function emAlta(array $idsArtigos, int $limite = 6): array
    {
        $pdo = Database::connect();
        $nomes = self::nomesCategorias();
        $artigos = self::artigosEmAlta($pdo, $idsArtigos, 3, $nomes);
        $foruns = self::topicosEmAlta($pdo, 2, $nomes);
        $noticias = self::noticiasRecentes($pdo, 2);

        // Alterna os tipos para o carrossel não ficar monótono.
        $itens = [];
        $filas = [$artigos, $foruns, $noticias];
        while (count($itens) < $limite && array_filter($filas)) {
            foreach ($filas as $i => $fila) {
                if ($fila && count($itens) < $limite) {
                    $itens[] = array_shift($filas[$i]);
                }
            }
        }

        return $itens;
    }

    public static function paraVoce(int $idUsuario, array $idsArtigos, int $limite = 6): array
    {
        $pdo = Database::connect();
        $nomes = self::nomesCategorias();
        $favoritas = self::categoriasFavoritas($pdo, $idUsuario);
        if (!$favoritas) {
            return [];
        }

        $itens = [];
        foreach ($favoritas as $slug) {
            $selo = 'Porque você acompanha ' . ($nomes[$slug] ?? $slug);
            foreach (self::artigosDaCategoria($pdo, $slug, $idsArtigos, $idUsuario, 2, $nomes) as $a) {
                $a['selo'] = $selo;
                $itens[] = $a;
            }
            foreach (self::topicosDaCategoria($pdo, $slug, 1, $nomes) as $t) {
                $t['selo'] = $selo;
                $itens[] = $t;
            }
            foreach (self::noticiasDaCategoria($pdo, $slug, 1) as $n) {
                $n['selo'] = $selo;
                $itens[] = $n;
            }
        }

        return array_slice($itens, 0, $limite);
    }

    /** Assuntos favoritos: leituras (1 ponto), respostas no fórum (1), tópicos (2) e resenhas (3). */
    public static function categoriasFavoritas(\PDO $pdo, int $idUsuario, int $quantas = 2): array
    {
        $pesos = [];
        $soma = static function (?string $slug, int $peso) use (&$pesos): void {
            if ($slug) {
                $pesos[$slug] = ($pesos[$slug] ?? 0) + $peso;
            }
        };

        $s = $pdo->prepare("SELECT referencia FROM Pontuacao WHERE id_usuario = ? AND atividade = 'leitura'");
        $s->execute([$idUsuario]);
        $lidos = array_map('intval', $s->fetchAll(\PDO::FETCH_COLUMN));
        if ($lidos) {
            $marcas = implode(',', array_fill(0, count($lidos), '?'));
            $q = $pdo->prepare("SELECT c.slug FROM artigo a JOIN categoria c ON c.id_categoria = a.id_categoria WHERE a.id_artigo IN ($marcas)");
            $q->execute($lidos);
            foreach ($q->fetchAll(\PDO::FETCH_COLUMN) as $slug) {
                $soma($slug, 1);
            }
        }

        $q = $pdo->prepare('SELECT c.slug FROM Resenha r JOIN artigo a ON a.id_artigo = r.id_artigo JOIN categoria c ON c.id_categoria = a.id_categoria WHERE r.id_usuario = ? AND r.publicado = 1');
        $q->execute([$idUsuario]);
        foreach ($q->fetchAll(\PDO::FETCH_COLUMN) as $slug) {
            $soma($slug, 3);
        }

        $q = $pdo->prepare('SELECT categoria FROM Topico WHERE id_usuario = ? AND publicado = 1');
        $q->execute([$idUsuario]);
        foreach ($q->fetchAll(\PDO::FETCH_COLUMN) as $slug) {
            $soma($slug, 2);
        }

        $q = $pdo->prepare('SELECT t.categoria FROM Resposta r JOIN Topico t ON t.id_topico = r.id_topico WHERE r.id_usuario = ? AND r.publicado = 1');
        $q->execute([$idUsuario]);
        foreach ($q->fetchAll(\PDO::FETCH_COLUMN) as $slug) {
            $soma($slug, 1);
        }

        arsort($pesos);

        return array_slice(array_keys($pesos), 0, $quantas);
    }

    // ------------------------------------------------------------------ consultas

    private static function nomesCategorias(): array
    {
        $nomes = [];
        foreach (Database::connect()->query('SELECT slug, nome FROM categoria') as $c) {
            $nomes[$c['slug']] = $c['nome'];
        }

        return $nomes;
    }

    private static function artigosEmAlta(\PDO $pdo, array $ids, int $limite, array $nomes): array
    {
        if (!$ids) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $dias = self::JANELA_DIAS;
        $sql = "SELECT a.id_artigo, a.titulo, a.resumo, a.imagem, a.link, a.fonte, a.icone, c.slug,
                       (SELECT COUNT(*) FROM Resenha r WHERE r.id_artigo = a.id_artigo AND r.publicado = 1
                            AND r.data_post >= (NOW() - INTERVAL $dias DAY)) AS resenhas,
                       (SELECT COUNT(*) FROM Pontuacao p WHERE p.atividade = 'leitura'
                            AND p.referencia = a.id_artigo AND p.criado_em >= (NOW() - INTERVAL $dias DAY)) AS leituras
                FROM artigo a
                JOIN categoria c ON c.id_categoria = a.id_categoria
                WHERE a.publicado = 1 AND a.id_artigo IN ($marcas)
                ORDER BY (resenhas * 3 + leituras) DESC, a.data_publicacao DESC, a.id_artigo DESC
                LIMIT " . (int) $limite;
        $q = $pdo->prepare($sql);
        $q->execute(array_map('intval', $ids));

        return array_map(function (array $a) use ($nomes) {
            $selo = 'Em alta';
            if ((int) $a['resenhas'] > 0) {
                $selo .= ' · ' . $a['resenhas'] . ((int) $a['resenhas'] === 1 ? ' resenha' : ' resenhas');
            } elseif ((int) $a['leituras'] > 0) {
                $selo .= ' · ' . $a['leituras'] . ((int) $a['leituras'] === 1 ? ' leitura' : ' leituras');
            }

            return self::itemArtigo($a, $nomes, $selo);
        }, $q->fetchAll());
    }

    private static function artigosDaCategoria(\PDO $pdo, string $slug, array $ids, int $idUsuario, int $limite, array $nomes): array
    {
        if (!$ids) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT a.id_artigo, a.titulo, a.resumo, a.imagem, a.link, a.fonte, a.icone, c.slug
                FROM artigo a
                JOIN categoria c ON c.id_categoria = a.id_categoria
                WHERE a.publicado = 1 AND c.slug = ? AND a.id_artigo IN ($marcas)
                ORDER BY a.data_publicacao DESC, a.id_artigo DESC
                LIMIT " . (int) $limite;
        $q = $pdo->prepare($sql);
        $q->execute(array_merge([$slug], array_map('intval', $ids)));

        return array_map(fn (array $a) => self::itemArtigo($a, $nomes, ''), $q->fetchAll());
    }

    private static function itemArtigo(array $a, array $nomes, string $selo): array
    {
        return [
            'tipo' => 'artigo',
            'id' => (int) $a['id_artigo'],
            'slug' => $a['slug'],
            'rotulo' => $nomes[$a['slug']] ?? 'Artigo',
            'selo' => $selo,
            'titulo' => $a['titulo'],
            'resumo' => $a['resumo'],
            'imagem' => $a['imagem'],
            'icone' => $a['icone'] ?: 'bi-journal-text',
            'externo' => !empty($a['link']),
            'link' => $a['link'],
            'fonte' => $a['fonte'],
        ];
    }

    private static function topicosEmAlta(\PDO $pdo, int $limite, array $nomes): array
    {
        $dias = self::JANELA_DIAS;
        $sql = "SELECT t.id_topico, t.categoria, t.titulo, t.mensagem,
                       COUNT(r.id_resposta) AS respostas
                FROM Topico t
                JOIN Pessoa p ON p.id_pessoa = t.id_usuario AND p.ativo = 1
                LEFT JOIN Resposta r ON r.id_topico = t.id_topico AND r.publicado = 1
                     AND r.criado_em >= (NOW() - INTERVAL $dias DAY)
                WHERE t.publicado = 1
                GROUP BY t.id_topico
                ORDER BY respostas DESC, t.criado_em DESC
                LIMIT " . (int) $limite;

        return array_map(function (array $t) use ($nomes) {
            $n = (int) $t['respostas'];

            return self::itemForum($t, $nomes, 'Em debate · ' . $n . ($n === 1 ? ' resposta' : ' respostas'));
        }, $pdo->query($sql)->fetchAll());
    }

    private static function topicosDaCategoria(\PDO $pdo, string $slug, int $limite, array $nomes): array
    {
        $q = $pdo->prepare(
            'SELECT t.id_topico, t.categoria, t.titulo, t.mensagem
             FROM Topico t JOIN Pessoa p ON p.id_pessoa = t.id_usuario AND p.ativo = 1
             WHERE t.publicado = 1 AND t.categoria = ?
             ORDER BY t.criado_em DESC LIMIT ' . (int) $limite
        );
        $q->execute([$slug]);

        return array_map(fn (array $t) => self::itemForum($t, $nomes, ''), $q->fetchAll());
    }

    private static function itemForum(array $t, array $nomes, string $selo): array
    {
        $resumo = trim(preg_replace('/\s+/', ' ', strip_tags((string) $t['mensagem'])));
        if (mb_strlen($resumo) > 180) {
            $resumo = mb_substr($resumo, 0, 177) . '...';
        }

        return [
            'tipo' => 'forum',
            'id' => (int) $t['id_topico'],
            'slug' => $t['categoria'],
            'rotulo' => 'Fórum · ' . ($nomes[$t['categoria']] ?? 'Discussão'),
            'selo' => $selo,
            'titulo' => $t['titulo'],
            'resumo' => $resumo,
            'imagem' => null,
            'icone' => 'bi-chat-square-text',
            'externo' => false,
            'link' => '#comunidade',
            'fonte' => null,
        ];
    }

    private static function noticiasRecentes(\PDO $pdo, int $limite): array
    {
        $rows = $pdo->query(
            'SELECT id_noticia, rotulo, classe_badge, titulo, resumo, imagem, link
             FROM noticia WHERE publicado = 1 AND link IS NOT NULL AND CHAR_LENGTH(link) > 0
             ORDER BY destaque DESC, data_publicacao DESC, id_noticia DESC LIMIT ' . (int) $limite
        )->fetchAll();

        return array_map(fn (array $n) => self::itemNoticia($n, 'Notícia recente'), $rows);
    }

    private static function noticiasDaCategoria(\PDO $pdo, string $slug, int $limite): array
    {
        $q = $pdo->prepare(
            'SELECT id_noticia, rotulo, classe_badge, titulo, resumo, imagem, link
             FROM noticia WHERE publicado = 1 AND link IS NOT NULL AND CHAR_LENGTH(link) > 0 AND classe_badge = ?
             ORDER BY data_publicacao DESC, id_noticia DESC LIMIT ' . (int) $limite
        );
        $q->execute(['badge-' . $slug]);

        return array_map(fn (array $n) => self::itemNoticia($n, ''), $q->fetchAll());
    }

    private static function itemNoticia(array $n, string $selo): array
    {
        return [
            'tipo' => 'noticia',
            'id' => (int) $n['id_noticia'],
            'slug' => preg_replace('/^badge-/', '', (string) $n['classe_badge']),
            'rotulo' => $n['rotulo'],
            'selo' => $selo,
            'titulo' => $n['titulo'],
            'resumo' => $n['resumo'],
            'imagem' => $n['imagem'],
            'icone' => 'bi-newspaper',
            'externo' => !empty($n['link']),
            'link' => $n['link'] ?: '#noticias',
            'fonte' => null,
        ];
    }
}
