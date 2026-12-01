<?php
namespace App\Services;

use App\Models\Database;

/**
 * Lê feeds RSS/Atom e guarda no banco apenas o que tem a ver com diversidade étnico-racial:
 * título, resumo curto e link da matéria original (o texto completo fica no site de origem).
 * Notícias vão para a tabela noticia; artigos para a tabela artigo. Repetidos são ignorados pelo link.
 */
class FeedImporter
{
    /** Roda a importação no máximo uma vez a cada $horas horas. */
    public static function seNecessario(int $horas = 6): void
    {
        $dir = __DIR__ . '/../../storage';
        $arquivo = $dir . '/ultima_importacao.txt';

        if (is_file($arquivo) && time() - (int) @file_get_contents($arquivo) < $horas * 3600) {
            return;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($arquivo, (string) time()); // marca antes, para não rodar em duplicidade

        try {
            self::importar();
        } catch (\PDOException $e) {
            @unlink($arquivo); // banco fora do ar ou sem a migração: tenta de novo na próxima visita
            error_log('[nexos] importação: ' . $e->getMessage());
        } catch (\Throwable $e) {
            error_log('[nexos] importação: ' . $e->getMessage());
        }
    }

    /**
     * @param bool $gravar false = só simula (não grava nada, mostra o que entraria e a pontuação)
     * @return array{noticias:int, artigos:int, novas:int, feeds:array, aceitas:string[], erros:string[]}
     */
    public static function importar(bool $gravar = true): array
    {
        $config = require __DIR__ . '/../../config/feeds.php';
        $inicio = microtime(true);

        $fortes = array_map([self::class, 'normalizar'], $config['termos_fortes']);
        $fracos = array_map([self::class, 'normalizar'], $config['termos_fracos']);
        $ignorar = array_map([self::class, 'normalizar'], $config['ignorar']);

        $pdo = Database::connect();

        $categorias = [];
        foreach ($pdo->query('SELECT id_categoria, slug FROM categoria') as $c) {
            $categorias[$c['slug']] = (int) $c['id_categoria'];
        }

        $existe = [
            'noticia' => $pdo->prepare('SELECT 1 FROM noticia WHERE link = ? LIMIT 1'),
            'artigo' => $pdo->prepare('SELECT 1 FROM artigo WHERE link = ? LIMIT 1'),
        ];
        $insereNoticia = $pdo->prepare(
            'INSERT INTO noticia (rotulo, classe_badge, titulo, resumo, imagem, link, destaque, publicado, data_publicacao)
             VALUES (?, ?, ?, ?, ?, ?, 0, 1, ?)'
        );
        $insereArtigo = $pdo->prepare(
            'INSERT INTO artigo (id_categoria, titulo, resumo, conteudo, imagem, icone, link, fonte, publicado, data_publicacao)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
        );
        $atualizaImagem = $pdo->prepare('UPDATE artigo SET imagem = ? WHERE link = ? AND imagem IS NULL');

        $novos = ['noticia' => 0, 'artigo' => 0];
        $paginasNoticia = 0; // quantas páginas de notícia já abertas para pegar a foto (poucas por rodada)
        $erros = [];
        $feedsInfo = [];
        $aceitas = [];
        $vistos = [];

        // Fontes de maior prioridade primeiro; dentro de cada nível, ordem embaralhada (todas têm vez).
        $porNivel = [];
        foreach ($config['feeds'] as $f) {
            $porNivel[(int) ($f['prioridade'] ?? 1)][] = $f;
        }
        krsort($porNivel);
        $listaFeeds = [];
        foreach ($porNivel as $grupo) {
            shuffle($grupo);
            $listaFeeds = array_merge($listaFeeds, $grupo);
        }

        // Baixa todos os feeds ao mesmo tempo (muito mais rápido do que um de cada vez).
        $paralelo = function_exists('curl_multi_init');
        $corpos = $paralelo ? self::baixarVarios(array_column($listaFeeds, 'url')) : [];

        foreach ($listaFeeds as $feed) {
            $tipo = ($feed['tipo'] ?? 'noticia') === 'artigo' ? 'artigo' : 'noticia';
            $limite = (int) $config['por_execucao'][$tipo];
            $limiteFeed = (int) ($config['por_feed'][$tipo] ?? $limite);

            $feedsInfo[] = ['url' => $feed['url'], 'lidos' => 0, 'aceitos' => 0];
            $idx = count($feedsInfo) - 1;

            if ($novos[$tipo] >= $limite) {
                continue;
            }
            if (microtime(true) - $inicio > (int) $config['tempo_max_segundos']) {
                $erros[] = 'Tempo esgotado antes de ler ' . $feed['url'];
                continue;
            }

            $corpo = $paralelo ? ($corpos[$feed['url']] ?? null) : self::baixar($feed['url']);
            if ($corpo === null) {
                $erros[] = 'Não foi possível baixar ' . $feed['url'];
                continue;
            }

            $limiteData = time() - ((int) $config['max_dias'][$tipo]) * 86400;

            foreach (self::lerItens($corpo) as $item) {
                if ($novos[$tipo] >= $limite || $feedsInfo[$idx]['aceitos'] >= $limiteFeed) {
                    break;
                }
                $feedsInfo[$idx]['lidos']++;

                if (!preg_match('#^https?://#i', $item['link'])) {
                    continue; // só aceita links http/https
                }

                $titulo = self::limpar($item['titulo']);
                $resumo = self::limpar($item['resumo']);
                $texto = self::normalizar($titulo . ' ' . $resumo);

                $pontos = self::pontuar($texto, $fortes, $fracos, $ignorar, (int) $config['minimo_termos_fracos']);
                if ($pontos === 0) {
                    continue;
                }

                $data = min(strtotime($item['data']) ?: time(), time());
                if ($data < $limiteData) {
                    continue;
                }

                if (isset($vistos[$item['link']])) {
                    continue;
                }
                $existe[$tipo]->execute([$item['link']]);
                if ($existe[$tipo]->fetchColumn()) {
                    if ($gravar && $tipo === 'artigo' && $item['imagem'] !== null) {
                        $atualizaImagem->execute([$item['imagem'], $item['link']]); // completa artigos antigos sem foto
                    }
                    continue;
                }

                $slug = self::categoria($texto);
                $dataSql = date('Y-m-d H:i:s', $data);

                // Logotipo ou imagem genérica do site não conta como foto da matéria
                if ($item['imagem'] !== null && self::imagemGenerica($item['imagem'])) {
                    $item['imagem'] = null;
                }

                // O feed não trouxe foto: usa a imagem de capa da própria matéria (og:image)
                if ($gravar && $item['imagem'] === null
                    && microtime(true) - $inicio < (int) $config['tempo_max_segundos']
                    && ($tipo === 'artigo' || $paginasNoticia < 3)) {
                    if ($tipo === 'noticia') {
                        $paginasNoticia++;
                    }
                    $item['imagem'] = self::imagemDaPagina($item['link']);
                }

                if ($gravar) {
                    if ($tipo === 'noticia') {
                        $insereNoticia->execute([
                            mb_substr($feed['nome'], 0, 40),
                            'badge-' . $slug,
                            self::cortar($titulo, 200),
                            self::cortar($resumo, 300),
                            $item['imagem'],
                            mb_substr($item['link'], 0, 255),
                            $dataSql,
                        ]);
                    } else {
                        $resumoCurto = self::cortar($resumo, 300);
                        $insereArtigo->execute([
                            $categorias[$slug] ?? reset($categorias),
                            self::cortar($titulo, 200),
                            $resumoCurto,
                            '<p>' . htmlspecialchars($resumoCurto, ENT_QUOTES, 'UTF-8') . '</p>',
                            $item['imagem'],
                            'bi-box-arrow-up-right',
                            mb_substr($item['link'], 0, 255),
                            mb_substr($feed['nome'], 0, 60),
                            $dataSql,
                        ]);
                    }
                }

                $vistos[$item['link']] = true;
                $novos[$tipo]++;
                $feedsInfo[$idx]['aceitos']++;
                $aceitas[] = sprintf(
                    '[%s] %d pts%s | %s (%s)',
                    $tipo,
                    $pontos,
                    $item['imagem'] !== null ? ' +foto' : '',
                    mb_substr($titulo, 0, 90),
                    $feed['nome']
                );
            }
        }

        // Completa a foto de artigos antigos que ficaram sem imagem (poucos por rodada)
        if ($gravar) {
            $semFoto = $pdo->query(
                'SELECT id_artigo, link FROM artigo WHERE link IS NOT NULL AND imagem IS NULL ORDER BY RAND() LIMIT 4'
            )->fetchAll();
            $salvaFoto = $pdo->prepare('UPDATE artigo SET imagem = ? WHERE id_artigo = ?');
            foreach ($semFoto as $s) {
                if (microtime(true) - $inicio > (int) $config['tempo_max_segundos'] + 8) {
                    break;
                }
                $img = self::imagemDaPagina($s['link']);
                if ($img !== null) {
                    $salvaFoto->execute([$img, $s['id_artigo']]);
                }
            }
        }

        // Mesma rotina para notícias antigas sem foto (alimenta os cartões em destaque)
        if ($gravar) {
            $semFotoN = $pdo->query(
                'SELECT id_noticia, link FROM noticia WHERE link IS NOT NULL AND imagem IS NULL ORDER BY RAND() LIMIT 3'
            )->fetchAll();
            $salvaFotoN = $pdo->prepare('UPDATE noticia SET imagem = ? WHERE id_noticia = ?');
            foreach ($semFotoN as $s) {
                if (microtime(true) - $inicio > (int) $config['tempo_max_segundos'] + 8) {
                    break;
                }
                $img = self::imagemDaPagina($s['link']);
                if ($img !== null) {
                    $salvaFotoN->execute([$img, $s['id_noticia']]);
                }
            }
        }

        return [
            'noticias' => $novos['noticia'],
            'artigos' => $novos['artigo'],
            'novas' => $novos['noticia'] + $novos['artigo'],
            'feeds' => $feedsInfo,
            'aceitas' => $aceitas,
            'erros' => $erros,
        ];
    }

    private static function baixar(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'NexosBot/1.0 (projeto escolar IF Baiano)',
            ]);
            $corpo = curl_exec($ch);
            $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($corpo === false) {
                error_log('[nexos] feed ' . $url . ': ' . curl_error($ch));
            }
            curl_close($ch);

            return ($corpo !== false && $codigo === 200) ? (string) $corpo : null;
        }

        $contexto = stream_context_create(['http' => [
            'timeout' => 4,
            'header' => "User-Agent: NexosBot/1.0 (projeto escolar IF Baiano)\r\n",
        ]]);
        $corpo = @file_get_contents($url, false, $contexto);

        return $corpo === false ? null : $corpo;
    }

    /** @return array<int, array{titulo:string, link:string, resumo:string, data:string, imagem:?string}> */
    private static function lerItens(string $xmlTexto): array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlTexto, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        if ($xml === false) {
            return [];
        }

        $itens = [];

        if (isset($xml->channel->item)) { // RSS 2.0
            foreach ($xml->channel->item as $i) {
                $itens[] = [
                    'titulo' => (string) $i->title,
                    'link' => trim((string) $i->link),
                    'resumo' => (string) $i->description,
                    'data' => (string) $i->pubDate,
                    'imagem' => self::imagemDoItem($i),
                ];
            }
        } elseif (isset($xml->entry)) { // Atom
            foreach ($xml->entry as $e) {
                $itens[] = [
                    'titulo' => (string) $e->title,
                    'link' => trim((string) $e->link['href']),
                    'resumo' => (string) ($e->summary ?: $e->content),
                    'data' => (string) ($e->updated ?: $e->published),
                    'imagem' => self::imagemDoItem($e),
                ];
            }
        }

        return $itens;
    }

    /** Procura a foto da matéria: enclosure, Media RSS ou a primeira <img> do conteúdo. */
    private static function imagemDoItem(\SimpleXMLElement $item): ?string
    {
        $candidatas = [];

        // RSS: <enclosure url="..." type="image/jpeg">
        foreach ($item->enclosure as $enc) {
            if (stripos((string) $enc['type'], 'image/') === 0) {
                $candidatas[] = (string) $enc['url'];
            }
        }
        // Atom: <link rel="enclosure" type="image/..." href="...">
        foreach ($item->link as $l) {
            if ((string) $l['rel'] === 'enclosure' && stripos((string) $l['type'], 'image/') === 0) {
                $candidatas[] = (string) $l['href'];
            }
        }

        // Media RSS: <media:content> e <media:thumbnail>
        $media = $item->children('http://search.yahoo.com/mrss/');
        foreach ($media->content as $m) {
            $url = (string) $m['url'];
            if ((string) $m['medium'] === 'image'
                || stripos((string) $m['type'], 'image/') === 0
                || preg_match('/\.(jpe?g|png|webp)(\?|$)/i', $url)) {
                $candidatas[] = $url;
            }
        }
        foreach ($media->thumbnail as $t) {
            $candidatas[] = (string) $t['url'];
        }

        // Primeira <img> do conteúdo completo ou do resumo
        $conteudo = $item->children('http://purl.org/rss/1.0/modules/content/');
        $trechos = [(string) $conteudo->encoded, (string) $item->description, (string) $item->content, (string) $item->summary];
        foreach ($trechos as $html) {
            if ($html !== '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m)) {
                $candidatas[] = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        foreach ($candidatas as $url) {
            $url = trim($url);
            if (self::imagemValida($url)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Baixa só o começo de uma página (até o </head>, onde ficam as metatags). Usa um User-Agent de navegador
     * porque muitos sites recusam robôs desconhecidos.
     */
    private static function baixarPagina(string $url): ?string
    {
        if (!function_exists('curl_init')) {
            return self::baixar($url);
        }

        $corpo = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: pt-BR,pt;q=0.9,en;q=0.8'],
            CURLOPT_WRITEFUNCTION => static function ($ch, string $dados) use (&$corpo): int {
                $corpo .= $dados;

                // Já veio o <head> inteiro (ou a página é enorme): para de baixar.
                return (stripos($corpo, '</head>') !== false || strlen($corpo) > 400000) ? 0 : strlen($dados);
            },
        ]);
        curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($codigo >= 200 && $codigo < 300 && $corpo !== '') ? $corpo : null;
    }

    /**
     * Garante que os cartões em destaque só usem notícias COM foto que abre de verdade.
     * - notícia com foto: confere (uma vez por semana) se a imagem carrega; se estiver quebrada, tira do banco;
     * - notícia sem foto: tenta pegar a foto da própria matéria agora e grava no banco.
     * Falhas ficam anotadas por 6 horas, para não insistir a cada visita.
     *
     * @param array $noticias lista já ordenada por prioridade (alterada por referência)
     */
    public static function completarFotosNoticias(array &$noticias, int $quantasComFoto = 2, int $tentativas = 6): void
    {
        $arqFalhas = __DIR__ . '/../../storage/fotos_falhas.json';
        $arqOk = __DIR__ . '/../../storage/fotos_verificadas.json';
        $ler = static fn (string $f): array => is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: []) : [];
        $falhas = $ler($arqFalhas);
        $ok = $ler($arqOk);
        $agora = time();
        $feitas = 0;
        $boas = 0;
        $salva = Database::connect()->prepare('UPDATE noticia SET imagem = ? WHERE id_noticia = ?');

        foreach ($noticias as &$n) {
            if ($boas >= $quantasComFoto) {
                break;
            }

            if (!empty($n['imagem'])) {
                if (($ok[$n['imagem']] ?? 0) > $agora - 7 * 86400) {
                    $boas++;
                    continue; // já conferida recentemente
                }
                if ($feitas >= $tentativas) {
                    continue;
                }
                $feitas++;
                if (self::imagemAcessivel($n['imagem'])) {
                    $ok[$n['imagem']] = $agora;
                    $boas++;
                    continue;
                }
                $salva->execute([null, $n['id_noticia']]); // foto quebrada: sai do banco
                $n['imagem'] = null;
            }

            if (empty($n['link']) || $feitas >= $tentativas) {
                continue;
            }
            if (($falhas[$n['link']] ?? 0) > $agora - 6 * 3600) {
                continue;
            }

            $feitas++;
            $img = self::imagemDaPagina($n['link']); // já confere que a imagem abre
            if ($img !== null) {
                $salva->execute([$img, $n['id_noticia']]);
                $n['imagem'] = $img;
                $ok[$img] = $agora;
                $boas++;
                unset($falhas[$n['link']]);
            } else {
                $falhas[$n['link']] = $agora;
            }
        }
        unset($n);

        if ($feitas > 0) {
            @file_put_contents($arqFalhas, json_encode(array_slice($falhas, -200, null, true)));
            @file_put_contents($arqOk, json_encode(array_slice($ok, -200, null, true)));
        }
    }

    /** Baixa vários endereços ao mesmo tempo. @return array<string, ?string> */
    private static function baixarVarios(array $urls, int $limiteSegundos = 8): array
    {
        $urls = array_values(array_unique($urls));
        $resultado = array_fill_keys($urls, null);
        $mh = curl_multi_init();
        $handles = [];
        foreach ($urls as $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => $limiteSegundos,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36 NexosBot/1.0',
                CURLOPT_HTTPHEADER => ['Accept: application/rss+xml, application/atom+xml, application/xml, text/xml, */*'],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$url] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $ativos);
            if ($ativos) {
                curl_multi_select($mh, 1.0);
            }
        } while ($ativos && $status === CURLM_OK);

        foreach ($handles as $url => $ch) {
            $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $corpo = curl_multi_getcontent($ch);
            if ($codigo === 200 && is_string($corpo) && $corpo !== '') {
                $resultado[$url] = $corpo;
            } else {
                error_log('[nexos] feed ' . $url . ': HTTP ' . $codigo . ' ' . curl_error($ch));
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);

        return $resultado;
    }

    /**
     * Logotipos e imagens padrão do site não servem como foto da matéria. Considera genérica a imagem cujo
     * nome indica logotipo/padrão, ou que já está sendo usada por outra notícia/artigo.
     */
    private static function imagemGenerica(string $url): bool
    {
        if (preg_match('/[\/_.\-](logo|logotipo|brand|default|placeholder|favicon|sprite|avatar|no-?image|sem-?imagem)[\/_.\-0-9]/i', $url)) {
            return true;
        }
        $q = Database::connect()->prepare(
            'SELECT (SELECT COUNT(*) FROM noticia WHERE imagem = ?) + (SELECT COUNT(*) FROM artigo WHERE imagem = ?)'
        );
        $q->execute([$url, $url]);

        return (int) $q->fetchColumn() > 0;
    }

    /** Tira do banco as imagens repetidas em várias notícias (são logotipos/imagens genéricas do site). */
    public static function limparImagensGenericas(): void
    {
        Database::connect()->exec(
            'UPDATE noticia n
             JOIN (SELECT imagem FROM noticia WHERE imagem IS NOT NULL GROUP BY imagem HAVING COUNT(*) > 1) d
               ON d.imagem = n.imagem
             SET n.imagem = NULL'
        );
    }

    /** Confere se o endereço devolve mesmo uma imagem (só lê o cabeçalho da resposta). */
    private static function imagemAcessivel(string $url): bool
    {
        if (!function_exists('curl_init')) {
            return true; // sem cURL não dá para conferir
        }

        $tipo = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            CURLOPT_HEADERFUNCTION => static function ($ch, string $linha) use (&$tipo): int {
                if (stripos($linha, 'content-type:') === 0) {
                    $tipo = strtolower(trim(substr($linha, 13)));
                }

                return strlen($linha);
            },
            CURLOPT_WRITEFUNCTION => static fn ($ch, string $dados): int => 0, // só interessa o cabeçalho
        ]);
        curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($codigo < 200 || $codigo >= 300) {
            return false;
        }

        return strpos($tipo, 'image/') === 0
            || (strpos($tipo, 'application/octet-stream') === 0 && preg_match('/\.(jpe?g|png|webp|avif)(\?|$)/i', $url));
    }

    /** Abre a página da matéria e lê a imagem de capa (og:image ou twitter:image). */
    private static function imagemDaPagina(string $url): ?string
    {
        $html = self::baixarPagina($url);
        if ($html === null) {
            return null;
        }
        $html = substr($html, 0, 300000);
        $padroes = [
            '/<link[^>]+rel=["\']image_src["\'][^>]*href=["\']([^"\']+)["\']/i',
            '/<meta[^>]+(?:property|name)=["\'](?:og:image(?::secure_url)?|twitter:image(?::src)?)["\'][^>]*content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\'](?:og:image(?::secure_url)?|twitter:image(?::src)?)["\']/i',
        ];
        foreach ($padroes as $padrao) {
            if (preg_match($padrao, $html, $m)) {
                $img = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if (strpos($img, '//') === 0) {
                    $img = 'https:' . $img;
                } elseif (isset($img[0]) && $img[0] === '/') {
                    $partes = parse_url($url);
                    $img = ($partes['scheme'] ?? 'https') . '://' . ($partes['host'] ?? '') . $img;
                }
                if (self::imagemValida($img) && !self::imagemGenerica($img) && self::imagemAcessivel($img)) {
                    return $img;
                }
            }
        }

        return null;
    }

    /** Aceita só http/https de até 255 caracteres e descarta pixels de rastreio, avatares e GIFs. */
    private static function imagemValida(string $url): bool
    {
        return $url !== ''
            && strlen($url) <= 255
            && preg_match('#^https?://#i', $url) === 1
            && preg_match('/pixel|tracking|feedburner|emoji|gravatar|avatar|spacer|\.gif(\?|$)/i', $url) !== 1;
    }

    private static function limpar(string $texto): string
    {
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    private static function cortar(string $texto, int $max): string
    {
        return mb_strlen($texto) <= $max ? $texto : rtrim(mb_substr($texto, 0, $max - 1)) . '…';
    }

    private static function normalizar(string $texto): string
    {
        return strtr(mb_strtolower($texto, 'UTF-8'), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
    }

    /** O termo precisa começar numa palavra ("racial" não casa com "tracial"). */
    private static function contem(string $texto, string $termo): bool
    {
        return $termo !== ''
            && preg_match('/(?<![a-z0-9])' . preg_quote($termo, '/') . '/u', $texto) === 1;
    }

    /**
     * Pontuação do texto: 2 pontos por termo forte diferente, 1 por termo fraco diferente.
     * Retorna 0 (rejeitado) se não houver nenhum termo forte e os fracos forem menos que o mínimo.
     */
    private static function pontuar(string $texto, array $fortes, array $fracos, array $ignorar, int $minimoFracos): int
    {
        $pontos = 0;
        $temForte = false;
        foreach ($fortes as $termo) {
            if (self::contem($texto, $termo)) {
                $temForte = true;
                $pontos += 2;
            }
        }

        $texto = str_replace($ignorar, ' ', $texto);
        $achados = 0;
        foreach ($fracos as $termo) {
            if (self::contem($texto, $termo)) {
                $achados++;
            }
        }

        if (!$temForte && $achados < $minimoFracos) {
            return 0;
        }

        return $pontos + $achados;
    }

    /** Escolhe a categoria (e a cor da etiqueta) pelo assunto. */
    private static function categoria(string $texto): string
    {
        if (preg_match('/indigen|quilomb|funai/', $texto)) {
            return 'indigena';
        }
        if (preg_match('/xenofob|imigrant|refugiad|migrant/', $texto)) {
            return 'imigracao';
        }
        if (preg_match('/escola|educacao|ensino|professor|estudante|10\.639|11\.645/', $texto)) {
            return 'educacao';
        }

        return 'historia';
    }
}
