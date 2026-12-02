<?php
// Gera e consulta os códigos de administrador (usados no cadastro do site).
//
//   Gerar os 4 códigos (só funciona se ainda não existir nenhum):
//       C:\xampp\php\php.exe bin\gerar_codigos_admin.php
//   Ver quais códigos já foram usados e por quem:
//       C:\xampp\php\php.exe bin\gerar_codigos_admin.php --listar
//   Perdeu os códigos? Apaga os que NÃO foram usados e gera novos (os já usados continuam registrados):
//       C:\xampp\php\php.exe bin\gerar_codigos_admin.php --refazer
//
// Os códigos aparecem UMA vez, na tela. No banco fica só o hash, então não dá para recuperá-los depois.
declare(strict_types=1);

spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/../app/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Models\Auth;
use App\Models\Database;

const QUANTIDADE = 4;
const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sem 0/O, 1/I para não confundir

function novoCodigo(): string
{
    $c = '';
    for ($i = 0; $i < 16; $i++) {
        $c .= ALFABETO[random_int(0, strlen(ALFABETO) - 1)];
    }

    return implode('-', str_split($c, 4)); // 80 bits de aleatoriedade
}

$db = Database::connect();
Auth::ensureAdminCodeTable();

if (in_array('--listar', $argv, true)) {
    $linhas = $db->query(
        'SELECT c.id_codigo, c.criado_em, c.usado_em, p.nome_pessoa, p.email
         FROM CodigoAdministrador c LEFT JOIN pessoa p ON p.id_pessoa = c.usado_por
         ORDER BY c.id_codigo'
    )->fetchAll();
    if (!$linhas) {
        echo "Nenhum código criado ainda. Rode este script sem opções para gerar os " . QUANTIDADE . ".\n";
        exit;
    }
    foreach ($linhas as $l) {
        $estado = $l['usado_em'] ? "USADO em {$l['usado_em']} por {$l['nome_pessoa']} ({$l['email']})" : 'livre';
        echo sprintf("#%d  criado em %s  -  %s\n", $l['id_codigo'], $l['criado_em'], $estado);
    }
    exit;
}

$refazer = in_array('--refazer', $argv, true);
$total = (int) $db->query('SELECT COUNT(*) FROM CodigoAdministrador')->fetchColumn();
if ($total > 0 && !$refazer) {
    echo "Já existem $total códigos. Use --listar para ver o estado deles, ou --refazer para trocar os que ainda não foram usados.\n";
    exit(1);
}

$usados = 0;
if ($refazer) {
    $usados = (int) $db->query('SELECT COUNT(*) FROM CodigoAdministrador WHERE usado_por IS NOT NULL')->fetchColumn();
    $db->exec('DELETE FROM CodigoAdministrador WHERE usado_por IS NULL');
}

$quantos = max(0, QUANTIDADE - $usados);
$insere = $db->prepare('INSERT INTO CodigoAdministrador (codigo_hash) VALUES (?)');
$codigos = [];
while (count($codigos) < $quantos) {
    $codigo = novoCodigo();
    $hash = Auth::hashAdminCode(Auth::normalizeAdminCode($codigo));
    try {
        $insere->execute([$hash]);
        $codigos[] = $codigo;
    } catch (\PDOException $e) { // hash repetido (praticamente impossível): sorteia outro
    }
}

echo "\nCÓDIGOS DE ADMINISTRADOR (cada um vale para UMA conta; guarde agora, não aparecem de novo):\n\n";
foreach ($codigos as $i => $c) {
    echo '  ' . ($i + 1) . ') ' . $c . "\n";
}
if ($usados > 0) {
    echo "\n($usados código(s) já foram usados e continuam registrados; por isso só foram gerados " . count($codigos) . " novos.)\n";
}
echo "\nEntregue cada código em particular a uma pessoa de confiança. Ela informa o código ao criar a conta.\n\n";
