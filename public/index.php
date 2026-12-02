<?php
declare(strict_types=1);

$base = dirname(dirname($_SERVER['SCRIPT_NAME']));
define('BASE_URL', rtrim(str_replace('\\', '/', $base), '/'));

spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/../app/' .
        str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/../app/helpers.php';

// Imagens enviadas (fotos de perfil, imagens das respostas): se o arquivo não existe neste computador,
// entrega a cópia guardada no banco (assim todos os computadores veem as mesmas imagens).
$caminhoRequisicao = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (preg_match('#(uploads/(?:avatars|respostas)/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp))$#i', $caminhoRequisicao, $m)) {
    $imageStoreClass = 'App\\Services\\ImageStore';
    $imageStoreClass::serve($m[1]);
    exit;
}

$url = explode('/', trim(($_GET['url'] ?? '') ?: 'home/index', '/'));

$controller = 'App\\Controllers\\' . ucfirst($url[0]) . 'Controller';
$method = $url[1] ?? 'index';
$params = array_slice($url, 2);

if (
    !class_exists($controller) ||
    !method_exists($controller, $method) ||
    !(new ReflectionMethod($controller, $method))->isPublic()
) {
    http_response_code(404);
    exit('Página não encontrada');
}

// As rotas da comunidade respondem em JSON: um erro (ou aviso do PHP) nunca pode devolver uma página HTML.
$respostaJson = ($url[0] ?? '') === 'community';
if ($respostaJson) {
    ini_set('display_errors', '0');
}

try {
    (new $controller())->$method(...$params);
} catch (Throwable $e) {
    error_log('[nexos] ' . $e->getMessage());
    if ($respostaJson) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['error' => ($e instanceof PDOException ? 'Erro no banco de dados: ' : 'Erro no servidor: ') . mb_substr($e->getMessage(), 0, 200)],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
    if (!$e instanceof PDOException) {
        throw $e;
    }
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="pt-BR"><meta charset="UTF-8"><title>Banco indisponível</title>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:15vh auto;padding:0 1rem">'
        . '<h1>Não foi possível acessar o banco de dados</h1>'
        . '<p>Verifique se o <strong>MySQL</strong> está iniciado no painel do XAMPP e se os dados em '
        . '<code>config/database.php</code> estão corretos.</p>'
        . '<p><small>Detalhe técnico: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></p>'
        . '</body></html>';
}