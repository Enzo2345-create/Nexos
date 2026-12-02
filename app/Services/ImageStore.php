<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Database;
use PDO;
use Throwable;

/** Armazena imagens enviadas também no banco para que apareçam em outros computadores. */
final class ImageStore
{
    private const MAX_BYTES = 3145728; // 3 MB, limite usado nos formulários de upload.

    /** @return array{kind:string,path:string,absolute:string,table:string,pathColumn:string,blobColumn:string}|null */
    private static function image(string $path): ?array
    {
        $path = str_replace(chr(92), '/', trim($path));
        if (!preg_match('~^uploads/(avatars|respostas)/([a-f0-9]{32})\.(jpg|png|webp)$~iD', $path, $m)) {
            return null;
        }

        $kind = strtolower($m[1]);
        $path = 'uploads/' . $kind . '/' . $m[2] . '.' . strtolower($m[3]);
        $root = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
        $absolute = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);

        if ($kind === 'avatars') {
            return ['kind' => $kind, 'path' => $path, 'absolute' => $absolute,
                'table' => 'Pessoa', 'pathColumn' => 'foto_de_perfil', 'blobColumn' => 'foto_dados'];
        }
        return ['kind' => $kind, 'path' => $path, 'absolute' => $absolute,
            'table' => 'Resposta', 'pathColumn' => 'imagem', 'blobColumn' => 'imagem_dados'];
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
        $stmt->execute([$table, $column]);
        return (bool)$stmt->fetchColumn();
    }

    /** Cria a coluna de cópia se faltar e se o usuário do banco tiver essa permissão. */
    private static function ensureBlobColumn(PDO $db, string $table, string $column): bool
    {
        if (self::columnExists($db, $table, $column)) {
            return true;
        }
        if (!in_array([$table, $column], [['Pessoa', 'foto_dados'], ['Resposta', 'imagem_dados']], true)) {
            return false;
        }
        try {
            $db->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` MEDIUMBLOB NULL');
        } catch (Throwable $e) {
            if (!self::columnExists($db, $table, $column)) {
                error_log('[nexos] coluna de armazenamento de imagem: ' . $e->getMessage());
                return false;
            }
        }
        return self::columnExists($db, $table, $column);
    }

    /** Copia para o banco a imagem que já foi gravada na pasta public/uploads. */
    public static function persist(string $path): void
    {
        $image = self::image($path);
        if ($image === null || !is_file($image['absolute']) || !is_readable($image['absolute'])) {
            return;
        }

        $size = @filesize($image['absolute']);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            return;
        }
        $info = @getimagesize($image['absolute']);
        $mimeByExtension = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $extension = strtolower(pathinfo($image['path'], PATHINFO_EXTENSION));
        if ($info === false || ($info['mime'] ?? '') !== ($mimeByExtension[$extension] ?? '')) {
            return;
        }
        $bytes = @file_get_contents($image['absolute']);
        if ($bytes === false) {
            return;
        }

        try {
            $db = Database::connect();
            if (!self::ensureBlobColumn($db, $image['table'], $image['blobColumn'])) {
                return; // A cópia no banco depende da permissão de alterar a tabela.
            }
            $sql = 'UPDATE ' . $image['table'] . ' SET ' . $image['blobColumn'] . '=? WHERE ' . $image['pathColumn'] . '=?';
            $stmt = $db->prepare($sql);
            $stmt->bindValue(1, $bytes, PDO::PARAM_LOB);
            $stmt->bindValue(2, $image['path'], PDO::PARAM_STR);
            $stmt->execute();
        } catch (Throwable $e) {
            error_log('[nexos] armazenamento de imagem: ' . $e->getMessage());
        }
    }

    /** Remove a cópia no banco e o arquivo local de uma foto antiga. */
    public static function remove(string $path): void
    {
        $image = self::image($path);
        if ($image === null) {
            return;
        }
        try {
            $db = Database::connect();
            if (self::columnExists($db, $image['table'], $image['blobColumn'])) {
                $sql = 'UPDATE ' . $image['table'] . ' SET ' . $image['blobColumn'] . '=NULL WHERE ' . $image['pathColumn'] . '=?';
                $db->prepare($sql)->execute([$image['path']]);
            }
        } catch (Throwable $e) {
            error_log('[nexos] remoção de cópia de imagem: ' . $e->getMessage());
        }

        if (is_file($image['absolute'])) {
            @unlink($image['absolute']);
        }
    }

    /** Envia a imagem ao navegador, usando o arquivo local ou a cópia do banco. */
    public static function serve(string $path): void
    {
        $image = self::image($path);
        if ($image === null) {
            http_response_code(404);
            exit;
        }

        $extension = strtolower(pathinfo($image['path'], PATHINFO_EXTENSION));
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$extension] ?? 'application/octet-stream';
        if (is_file($image['absolute']) && is_readable($image['absolute'])) {
            header('Content-Type: ' . $mime);
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: public, max-age=86400');
            header('Content-Length: ' . (string)filesize($image['absolute']));
            readfile($image['absolute']);
            exit;
        }

        try {
            $db = Database::connect();
            if (!self::columnExists($db, $image['table'], $image['blobColumn'])) {
                http_response_code(404);
                exit;
            }
            $sql = 'SELECT ' . $image['blobColumn'] . ' FROM ' . $image['table'] . ' WHERE ' . $image['pathColumn'] . '=? AND ' . $image['blobColumn'] . ' IS NOT NULL LIMIT 1';
            $stmt = $db->prepare($sql);
            $stmt->execute([$image['path']]);
            $bytes = $stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('[nexos] leitura de imagem: ' . $e->getMessage());
            http_response_code(404);
            exit;
        }

        if (!is_string($bytes) || $bytes === '') {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=86400');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    /** Envia ao banco as imagens locais ainda sem cópia, como espera o HomeController. */
    public static function syncLocal(): void
    {
        try {
            $db = Database::connect();
            foreach ([
                ['Pessoa', 'foto_de_perfil', 'foto_dados'],
                ['Resposta', 'imagem', 'imagem_dados'],
            ] as [$table, $pathColumn, $blobColumn]) {
                if (!self::columnExists($db, $table, $pathColumn) || !self::ensureBlobColumn($db, $table, $blobColumn)) {
                    continue;
                }
                $sql = 'SELECT ' . $pathColumn . ' FROM ' . $table . ' WHERE ' . $pathColumn . ' IS NOT NULL AND ' . $blobColumn . ' IS NULL';
                foreach ($db->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $path) {
                    self::persist((string)$path);
                }
            }
        } catch (Throwable $e) {
            error_log('[nexos] sincronização de imagens: ' . $e->getMessage());
        }
    }
}