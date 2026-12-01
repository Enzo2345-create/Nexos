<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Database;
use App\Validators\UserValidator;

class UserController {
    public function index(): void {
        $this->requireAdmin();
        $this->render('users/index', [
            'title' => 'Usuários',
            'users' => User::all(),
            'csrf' => $this->csrfToken(),
        ]);
    }
    public function show(string $id = ''): void {
    $this->requireAdmin();
    $user = User::find((int) $id);

    if (!$user) {
            http_response_code(404);
            exit('Usuário não encontrado');
        }

        $this->render('users/show', [
            'title' => 'Dados do usuário',
            'user' => $user,
        ]);
    }
    public function create(): void {
        $this->requireAdmin();
        $this->render('users/form', [
            'title' => 'Novo usuário',
            'errors' => [],
            'old' => [],
            'csrf' => $this->csrfToken(),
        ]);
    }
    public function store(): void {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido');
        }
        $this->checkCsrf();
        $input = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'cpf' => preg_replace('/\D/', '', $_POST['cpf'] ?? ''),
            'birth_date' => trim($_POST['birth_date'] ?? ''),
        ];
        $errors = (new UserValidator())->validate($input);
        if (!$errors && User::emailExists($input['email'])) {
            $errors['email'] = 'Este e-mail já está cadastrado.';
        }
        if (!$errors && User::cpfExists($input['cpf'])) {
            $errors['cpf'] = 'Este CPF já está cadastrado.';
        }
        if ($errors) {
            http_response_code(422);
            $this->render('users/form', [
                'title' => 'Novo usuário',
                'errors' => $errors,
                'old' => $input,
                'csrf' => $this->csrfToken(),
            ]);
            return;
        }
        User::create($input);
        header('Location: ' . url('user/index'));
        exit;
    }
    public function deleteAccount(string $id = ''): void {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido');
        }
        $this->checkCsrf();
        $targetId = (int) $id;
        $currentId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($targetId < 1 || $targetId === $currentId) {
            http_response_code(422);
            exit('Não é possível excluir esta conta por esta tela.');
        }
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $check = $db->prepare(
                'SELECT u.foto_de_perfil FROM Pessoa p JOIN Usuario u ON u.id_pessoa=p.id_pessoa
                 WHERE p.id_pessoa=? AND p.ativo=1
                   AND NOT EXISTS (SELECT 1 FROM Administrador a WHERE a.id_pessoa=p.id_pessoa)
                 FOR UPDATE'
            );
            $check->execute([$targetId]);
            $account = $check->fetch();
            if (!$account) {
                $db->rollBack();
                http_response_code(404);
                exit('Usuário não encontrado ou não pode ser excluído.');
            }
            $replyPhotos = [];
            if ($db->query("SHOW COLUMNS FROM Resposta LIKE 'imagem'")->fetch()) {
                $images = $db->prepare(
                    'SELECT imagem FROM Resposta
                     WHERE imagem IS NOT NULL AND (id_usuario=? OR id_topico IN
                       (SELECT id_topico FROM Topico WHERE id_usuario=?))'
                );
                $images->execute([$targetId, $targetId]);
                $replyPhotos = $images->fetchAll(\PDO::FETCH_COLUMN);
            }
            $delete = $db->prepare('DELETE FROM Pessoa WHERE id_pessoa=?');
            $delete->execute([$targetId]);
            if ($delete->rowCount() !== 1) {
                throw new \RuntimeException('A conta não foi excluída.');
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $photos = array_unique(array_merge([$account['foto_de_perfil'] ?? ''], $replyPhotos));
        foreach ($photos as $photo) {
            if (preg_match('#^uploads/(avatars|respostas)/[a-f0-9]{32}\.(jpg|png|webp)$#', $photo)) {
                @unlink(__DIR__ . '/../../public/' . $photo);
            }
        }
        header('Location: ' . url('user/index?excluida=1'));
        exit;
    }
    private function csrfToken(): string {
        session_status() === PHP_SESSION_NONE && session_start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    private function requireAdmin(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (($_SESSION['user']['role'] ?? '') !== 'administrador') { http_response_code(403); exit('Área exclusiva para administradores.'); }
    }
    private function checkCsrf(): void {
        session_status() === PHP_SESSION_NONE && session_start();
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Token inválido');
        }
    }
    private function render(string $view, array $data = []): void {
        $base = __DIR__ . '/../Views/';
        $renderFile = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__file;
            return ob_get_clean();
        };
        $content = $renderFile($base . $view . '.php', $data);
        $vars = $data + ['content' => $content];
        echo $renderFile($base . 'layouts/main.php', $vars);
    }
}
