<?php
namespace App\Models;

class Auth
{
    public static function emailOrCpfExists(string $email, string $cpf): bool
    {
        $stmt = Database::connect()->prepare(
            'SELECT 1 FROM pessoa WHERE (email = ? OR cpf = ?) AND ativo = 1 LIMIT 1'
        );
        $stmt->execute([$email, $cpf]);
        return (bool) $stmt->fetchColumn();
    }

    // ---------------------------------------------------------------- códigos de administrador

    /** Cria a tabela dos códigos (só guarda o hash SHA-256: o código em si nunca fica salvo). */
    public static function ensureAdminCodeTable(): void
    {
        Database::connect()->exec(
            'CREATE TABLE IF NOT EXISTS CodigoAdministrador (
                id_codigo INT AUTO_INCREMENT PRIMARY KEY,
                codigo_hash CHAR(64) NOT NULL UNIQUE,
                usado_por INT NULL,
                usado_em DATETIME NULL,
                criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_codigo_admin_pessoa FOREIGN KEY (usado_por) REFERENCES pessoa(id_pessoa) ON DELETE SET NULL
            ) CHARACTER SET utf8mb4'
        );
    }

    /** Deixa o código em letras maiúsculas e números, sem hífens ou espaços. */
    public static function normalizeAdminCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public static function hashAdminCode(string $normalizedCode): string
    {
        return hash('sha256', $normalizedCode);
    }

    /** O código existe e ainda não foi usado? */
    public static function adminCodeAvailable(string $hash): bool
    {
        $stmt = Database::connect()->prepare('SELECT 1 FROM CodigoAdministrador WHERE codigo_hash = ? AND usado_por IS NULL LIMIT 1');
        $stmt->execute([$hash]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Cria a conta. Com $adminCodeHash, a conta já nasce administradora: o código é consumido na mesma transação
     * (se outra pessoa usou o código no mesmo instante, nada é criado e lança DomainException).
     */
    public static function createUser(array $data, ?string $adminCodeHash = null): int
    {
        $db = Database::connect();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'INSERT INTO pessoa (nome_pessoa, nome_usuario, email, senha, cpf, dt_nasc)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['name'],
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['cpf'],
                $data['birth_date'],
            ]);
            $id = (int) $db->lastInsertId();

            $stmt = $db->prepare('INSERT INTO usuario (id_pessoa) VALUES (?)');
            $stmt->execute([$id]);

            if ($adminCodeHash !== null) {
                $stmt = $db->prepare('UPDATE CodigoAdministrador SET usado_por = ?, usado_em = NOW() WHERE codigo_hash = ? AND usado_por IS NULL');
                $stmt->execute([$id, $adminCodeHash]);
                if ($stmt->rowCount() !== 1) {
                    throw new \DomainException('codigo_admin_invalido');
                }
                $stmt = $db->prepare('INSERT INTO administrador (id_pessoa, cargo, salario) VALUES (?, ?, 0.00)');
                $stmt->execute([$id, 'Administrador da plataforma']);
            }
            $db->commit();

            return $id;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT p.id_pessoa, p.nome_pessoa, p.nome_usuario, p.email, p.senha, u.foto_de_perfil,
                    CASE WHEN a.id_pessoa IS NOT NULL THEN "administrador" ELSE "usuario" END AS role
             FROM pessoa p
             LEFT JOIN usuario u ON u.id_pessoa = p.id_pessoa
             LEFT JOIN administrador a ON a.id_pessoa = p.id_pessoa
             WHERE p.email = ? AND p.ativo = 1 AND (u.id_pessoa IS NOT NULL OR a.id_pessoa IS NOT NULL)
             LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function findInactiveByEmail(string $email): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT id_pessoa, nome_pessoa, nome_usuario, email, senha
             FROM pessoa WHERE email = ? AND ativo = 0 LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function reactivateAccount(int $id): void
    {
        $stmt = Database::connect()->prepare('UPDATE pessoa SET ativo = 1 WHERE id_pessoa = ? AND ativo = 0');
        $stmt->execute([$id]);
    }

    public static function updateProfilePhoto(int $userId, string $photoPath): void
    {
        $stmt = Database::connect()->prepare(
            'UPDATE usuario SET foto_de_perfil = ? WHERE id_pessoa = ?'
        );
        $stmt->execute([$photoPath, $userId]);
    }

    public static function updateProfile(int $id, array $data): void
    {
        $stmt = Database::connect()->prepare('UPDATE Pessoa SET nome_pessoa=?, nome_usuario=?, email=?, cpf=?, dt_nasc=? WHERE id_pessoa=?');
        $stmt->execute([$data['name'], $data['username'], $data['email'], $data['cpf'], $data['birth_date'], $id]);
        if (!empty($data['password'])) {
            $stmt = Database::connect()->prepare('UPDATE Pessoa SET senha=? WHERE id_pessoa=?');
            $stmt->execute([password_hash($data['password'], PASSWORD_DEFAULT), $id]);
        }
    }

    public static function profileExists(int $id, string $email, string $username): bool
    {
        $stmt = Database::connect()->prepare('SELECT 1 FROM Pessoa WHERE (email=? OR nome_usuario=?) AND id_pessoa<>?');
        $stmt->execute([$email, $username, $id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function cpfExists(int $id,string $cpf): bool
    {
        $stmt=Database::connect()->prepare('SELECT 1 FROM Pessoa WHERE cpf=? AND id_pessoa<>?');$stmt->execute([$cpf,$id]);return (bool)$stmt->fetchColumn();
    }

    public static function publicProfile(int $id): ?array
    {
        $stmt = Database::connect()->prepare('SELECT p.id_pessoa,p.nome_pessoa,p.nome_usuario,p.email,p.cpf,p.dt_nasc,u.foto_de_perfil FROM Pessoa p JOIN Usuario u USING(id_pessoa) WHERE p.id_pessoa=? AND p.ativo=1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function deleteAccount(int $id): void
    {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            // Mantém os registros no banco, mas desativa tudo que pode aparecer publicamente.
            foreach (['Topico', 'Resposta', 'Resenha'] as $table) {
                $stmt = $db->prepare("UPDATE {$table} SET publicado=0 WHERE id_usuario=?");
                $stmt->execute([$id]);
            }
            $stmt = $db->prepare('UPDATE Pessoa SET ativo=0 WHERE id_pessoa=?');
            $stmt->execute([$id]);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function activityHistory(int $id): array
    {
        $stmt=Database::connect()->prepare('SELECT atividade,pontos,criado_em FROM Pontuacao WHERE id_usuario=? ORDER BY criado_em DESC LIMIT 30');$stmt->execute([$id]);return $stmt->fetchAll();
    }

    public static function totalPoints(int $id): int
    {
        $stmt=Database::connect()->prepare('SELECT COALESCE(SUM(pontos),0) FROM Pontuacao WHERE id_usuario=?');$stmt->execute([$id]);return (int)$stmt->fetchColumn();
    }

    public static function activityDates(int $id): array
    {
        $stmt=Database::connect()->prepare('SELECT DISTINCT DATE(criado_em) AS dia FROM Pontuacao WHERE id_usuario=?');$stmt->execute([$id]);return array_column($stmt->fetchAll(),'dia');
    }
}
