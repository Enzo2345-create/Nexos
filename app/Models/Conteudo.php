<?php
namespace App\Models;

/**
 * Busca no banco os artigos e as notícias exibidos na página inicial.
 */
class Conteudo
{
    public static function categorias(): array
    {
        return Database::connect()
            ->query('SELECT slug, nome FROM categoria ORDER BY id_categoria')
            ->fetchAll();
    }

    /**
     * Artigos externos mais recentes (com link) e, como reserva, os artigos fixos da equipe (sem link).
     * Quando já há externos suficientes (config 'ocultar_fixos_com_externos'), os fixos não aparecem.
     */
    public static function artigos(int $limiteExternos = 6): array
    {
        $config = require __DIR__ . '/../../config/feeds.php';
        $minimo = (int) ($config['ocultar_fixos_com_externos'] ?? 0);

        $pdo = Database::connect();
        $base = 'SELECT a.id_artigo, a.titulo, a.resumo, a.conteudo, a.imagem, a.imagem_alt, a.icone,
                        a.link, a.fonte, c.slug, c.nome AS categoria,
                        (SELECT COUNT(*) FROM Resenha rc WHERE rc.id_artigo = a.id_artigo AND rc.publicado = 1) AS resenhas,
                        COALESCE(p.nome_pessoa, a.fonte, \'Equipe Nexos\') AS autor
                 FROM artigo a
                 INNER JOIN categoria c ON c.id_categoria = a.id_categoria
                 LEFT JOIN Pessoa p ON p.id_pessoa=a.id_admin
                 WHERE a.publicado = 1 ';

        $stmt = $pdo->prepare(
            $base . 'AND a.link IS NOT NULL ORDER BY a.data_publicacao DESC, a.id_artigo DESC LIMIT :limite'
        );
        $stmt->bindValue(':limite', 80, \PDO::PARAM_INT);
        $stmt->execute();
        $todos = $stmt->fetchAll();

        // Alterna entre as fontes (uma de cada vez) para a lista não ficar só com o site que publica mais.
        $porFonte = [];
        foreach ($todos as $r) {
            $porFonte[(string) $r['fonte']][] = $r;
        }
        $externos = [];
        while (count($externos) < $limiteExternos) {
            $adicionou = false;
            foreach (array_keys($porFonte) as $fonte) {
                if (count($externos) >= $limiteExternos) {
                    break;
                }
                if ($porFonte[$fonte]) {
                    $externos[] = array_shift($porFonte[$fonte]);
                    $adicionou = true;
                }
            }
            if (!$adicionou) {
                break;
            }
        }

        // Artigos externos que já receberam resenhas continuam na lista, mesmo quando saem dos mais recentes.
        $ids = array_column($externos, 'id_artigo');
        $comResenha = $pdo->query(
            $base . 'AND a.link IS NOT NULL
                     AND EXISTS (SELECT 1 FROM Resenha r WHERE r.id_artigo = a.id_artigo AND r.publicado = 1)
                     ORDER BY a.data_publicacao DESC, a.id_artigo DESC'
        )->fetchAll();
        foreach ($comResenha as $r) {
            if (!in_array($r['id_artigo'], $ids)) {
                $externos[] = $r;
            }
        }

        if ($minimo > 0 && count($externos) >= $minimo) {
            // mesmo com os artigos da equipe ocultos, os que já têm resenha continuam na lista
            $propriosComResenha = $pdo->query(
                $base . 'AND a.link IS NULL
                         AND EXISTS (SELECT 1 FROM Resenha r WHERE r.id_artigo = a.id_artigo AND r.publicado = 1)
                         ORDER BY a.data_publicacao ASC, a.id_artigo ASC'
            )->fetchAll();

            return array_merge($propriosComResenha, $externos);
        }

        $proprios = $pdo
            ->query($base . 'AND a.link IS NULL ORDER BY a.data_publicacao ASC, a.id_artigo ASC')
            ->fetchAll();

        return array_merge($proprios, $externos);
    }

    /** Prioridade de cada fonte (3 = maior peso), lida de config/feeds.php pelo nome da fonte. */
    private static function prioridades(): array
    {
        static $mapa = null;
        if ($mapa === null) {
            $mapa = [];
            $cfg = @include __DIR__ . '/../../config/feeds.php';
            foreach (($cfg['feeds'] ?? []) as $f) {
                $nome = mb_substr($f['nome'], 0, 40);
                $mapa[$nome] = max($mapa[$nome] ?? 0, (int) ($f['prioridade'] ?? 1));
            }
        }

        return $mapa;
    }

    /**
     * Candidatas aos cartões em destaque: as marcadas como destaque primeiro e, depois, as das fontes de maior
     * prioridade (e mais recentes). Quem escolhe as que vão para a tela é o HomeController (só com foto).
     */
    public static function noticiasDestaque(int $quantas = 2): array
    {
        $todas = Database::connect()->query(
            'SELECT id_noticia, rotulo, classe_badge, titulo, resumo, imagem, link, destaque, data_publicacao
             FROM noticia
             WHERE publicado = 1 AND link IS NOT NULL AND CHAR_LENGTH(link) > 0 AND data_publicacao >= (NOW() - INTERVAL 21 DAY)
             ORDER BY destaque DESC, data_publicacao DESC, id_noticia DESC
             LIMIT 120'
        )->fetchAll();

        $prio = self::prioridades();
        usort($todas, static function (array $a, array $b) use ($prio): int {
            return [(int) $b['destaque'], $prio[$b['rotulo']] ?? 1, $b['data_publicacao']]
                <=> [(int) $a['destaque'], $prio[$a['rotulo']] ?? 1, $a['data_publicacao']];
        });

        return array_slice($todas, 0, $quantas);
    }

    /**
     * Lista de notícias: alterna entre as fontes (as de maior prioridade primeiro) para não ficar só com o site
     * que publica mais. O resultado é exibido do mais novo para o mais antigo.
     *
     * @param int[] $excluirIds notícias que já aparecem em destaque
     */
    public static function noticias(int $limite = 6, array $excluirIds = []): array
    {
        $excluirIds = array_values(array_map('intval', $excluirIds)) ?: [0];
        $marcas = implode(',', array_fill(0, count($excluirIds), '?'));
        $stmt = Database::connect()->prepare(
            "SELECT id_noticia, rotulo, classe_badge, titulo, resumo, link, data_publicacao
             FROM noticia
             WHERE publicado = 1 AND link IS NOT NULL AND CHAR_LENGTH(link) > 0 AND id_noticia NOT IN ($marcas)
             ORDER BY data_publicacao DESC, id_noticia DESC
             LIMIT 120"
        );
        $stmt->execute($excluirIds);

        $prio = self::prioridades();
        $porFonte = [];
        foreach ($stmt->fetchAll() as $n) {
            $porFonte[$n['rotulo']][] = $n;
        }
        // fontes de maior prioridade vêm primeiro em cada rodada; empate: a que publicou mais recentemente
        uksort($porFonte, static function (string $a, string $b) use ($prio, $porFonte): int {
            return [$prio[$b] ?? 1, $porFonte[$b][0]['data_publicacao']] <=> [$prio[$a] ?? 1, $porFonte[$a][0]['data_publicacao']];
        });

        $lista = [];
        while (count($lista) < $limite) {
            $adicionou = false;
            foreach (array_keys($porFonte) as $fonte) {
                if (count($lista) >= $limite) {
                    break;
                }
                if ($porFonte[$fonte]) {
                    $lista[] = array_shift($porFonte[$fonte]);
                    $adicionou = true;
                }
            }
            if (!$adicionou) {
                break;
            }
        }
        usort($lista, static fn (array $a, array $b): int => strcmp($b['data_publicacao'], $a['data_publicacao']));

        return $lista;
    }
}
