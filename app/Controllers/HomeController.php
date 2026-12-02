<?php
namespace App\Controllers;

use App\Models\Conteudo;
use App\Models\Destaques;
use App\Services\FeedImporter;

class HomeController
{
    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $csrfToken = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

        // Envia para o banco as imagens que estão só neste computador (a cada 10 minutos por visitante):
        // é o que faz a foto de cada pessoa aparecer nos outros computadores que usam o mesmo banco.
        if (($_SESSION['imagens_sync'] ?? 0) < time() - 600) {
            $_SESSION['imagens_sync'] = time();
            try {
                $imageStore = 'App\\Services\\ImageStore';
                if (class_exists($imageStore) && is_callable([$imageStore, 'syncLocal'])) {
                    call_user_func([$imageStore, 'syncLocal']);
                }
            } catch (\Throwable $e) {
                error_log('[nexos] sincronização de imagens: ' . $e->getMessage());
            }
        }
        $userPoints = 0;
        if (!empty($_SESSION['user']['id'])) {
            try {
                $stmt = \App\Models\Database::connect()->prepare('SELECT COALESCE(SUM(pontos),0) FROM Pontuacao WHERE id_usuario=?');
                $stmt->execute([(int)$_SESSION['user']['id']]);
                $userPoints = (int)$stmt->fetchColumn();
            } catch (\PDOException $e) { /* migrations may not have been applied yet */ }
        }
        $dados = [
            'categorias' => [],
            'artigos' => [],
            'noticiasDestaque' => [],
            'noticias' => [],
            'conteudoErro' => '',
            'destaquesAlta' => [],
            'destaquesVoce' => [],
        ];

        // Busca notícias novas na internet (no máximo a cada 6 horas) antes de ler do banco.
        FeedImporter::seNecessario(6);

        // Se o banco estiver fora do ar ou sem as tabelas, a página abre mesmo assim.
        try {
            $dados['categorias'] = Conteudo::categorias();
            $dados['artigos'] = Conteudo::artigos();
            // Só entram em destaque notícias COM foto que abre de verdade (as sem foto vão para a lista ao lado).
            try {
                FeedImporter::limparImagensGenericas(); // logotipos repetidos não valem como foto
            } catch (\Throwable $e) {
                error_log('[nexos] limpeza de imagens: ' . $e->getMessage());
            }
            $pool = Conteudo::noticiasDestaque(24);
            try {
                FeedImporter::completarFotosNoticias($pool, 4, 10);
            } catch (\Throwable $e) {
                error_log('[nexos] fotos das notícias: ' . $e->getMessage());
            }
            // Quatro destaques, todos com foto e no máximo 2 do mesmo veículo (se faltar, completa sem esse limite).
            $comFoto = array_values(array_filter($pool, static fn ($n) => !empty($n['imagem'])));
            $escolhidas = [];
            $porVeiculo = [];
            foreach ($comFoto as $n) {
                if (count($escolhidas) >= 4) {
                    break;
                }
                if (($porVeiculo[$n['rotulo']] ?? 0) >= 2) {
                    continue;
                }
                $escolhidas[] = $n;
                $porVeiculo[$n['rotulo']] = ($porVeiculo[$n['rotulo']] ?? 0) + 1;
            }
            foreach ($comFoto as $n) {
                if (count($escolhidas) >= 4) {
                    break;
                }
                if (!in_array($n['id_noticia'], array_column($escolhidas, 'id_noticia'))) {
                    $escolhidas[] = $n;
                }
            }
            $dados['noticiasDestaque'] = $escolhidas;
            $dados['noticias'] = Conteudo::noticias(
                6 + (4 - count($dados['noticiasDestaque'])),
                array_column($dados['noticiasDestaque'], 'id_noticia')
            );
        } catch (\PDOException $e) {
            error_log('[nexos] conteúdo: ' . $e->getMessage());
            $dados['conteudoErro'] = 'Não foi possível carregar o conteúdo do banco. '
                . 'Confira se o MySQL está ligado e se os arquivos database/conteudo.sql e database/externos.sql foram executados.';
        }

        // Carrossel "Em alta" / "Para você": se algo falhar aqui, o resto da página continua normal.
        try {
            $ids = array_map('intval', array_column($dados['artigos'], 'id_artigo'));
            $dados['destaquesAlta'] = Destaques::emAlta($ids, 6);
            if (!empty($_SESSION['user']['id'])) {
                $dados['destaquesVoce'] = Destaques::paraVoce((int) $_SESSION['user']['id'], $ids, 6);
            }
        } catch (\Throwable $e) {
            error_log('[nexos] destaques: ' . $e->getMessage());
        }

        $this->render('home/index', $dados + [
            'csrfToken' => $csrfToken,
            'userPoints' => $userPoints,
            'title' => 'Nexos | Fórum de Discussão sobre Diversidade Étnico-Racial',
            'pageScript' => 'js/script.js',
            'homePage' => true,
        ]);
    }

    private function render(string $view, array $data = []): void
    {
        $base = __DIR__ . '/../Views/';
        $renderFile = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        };
        $content = $renderFile($base . $view . '.php', $data);
        $vars = $data + ['content' => $content];
        echo $renderFile($base . 'layouts/main.php', $vars);
    }
    private function csrfToken(): string {
        session_status() === PHP_SESSION_NONE && session_start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    private function checkCsrf(): void {
        session_status() === PHP_SESSION_NONE && session_start();
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Token inválido');
        }
    }
}
