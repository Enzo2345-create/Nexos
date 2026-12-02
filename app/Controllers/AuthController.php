<?php
namespace App\Controllers;

use App\Models\Auth;

class AuthController
{
    public function login(): void
    {
        $this->startSession();
        $csrf = $this->csrfToken();
        $success = $_SESSION['reactivated_message'] ?? '';
        unset($_SESSION['reactivated_message']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? Auth::findByEmail($email) : null;

            if ($user && password_verify($password, $user['senha'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id_pessoa'],
                    'name' => $user['nome_pessoa'],
                    'username' => $user['nome_usuario'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'photo' => $user['foto_de_perfil'],
                ];
                header('Location: ' . url('home/index'));
                exit;
            }

            http_response_code(401);
            $error = 'E-mail ou senha inválidos.';
        } else {
            $error = '';
        }

        $this->render('auth/login', [
            'title' => 'Entrar | Nexos',
            'error' => $error,
            'success' => $success,
            'email' => $email ?? '',
            'csrf' => $csrf,
        ]);
    }

    public function reactivate(): void
    {
        $this->startSession();
        $csrf = $this->csrfToken();
        $email = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? Auth::findInactiveByEmail($email) : null;

            if ($user && password_verify($password, $user['senha'])) {
                Auth::reactivateAccount((int) $user['id_pessoa']);
                $_SESSION['reactivated_message'] = 'Que bom ter você de volta! Sua conta foi reativada com sucesso.';
                header('Location: ' . url('auth/login'));
                exit;
            }

            http_response_code(422);
            $error = 'Não encontramos uma conta desativada com esses dados. Confira o e-mail e a senha.';
        }

        $this->render('auth/reactivate', [
            'title' => 'Reativar conta | Nexos',
            'csrf' => $csrf,
            'email' => $email,
            'error' => $error,
        ]);
    }

    public function register(): void
    {
        $this->startSession();
        $input = [
            'name' => trim($_POST['name'] ?? ''),
            'username' => preg_replace('/[^a-zA-Z0-9_.-]/', '', trim($_POST['username'] ?? '')),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'cpf' => preg_replace('/\D/', '', $_POST['cpf'] ?? ''),
            'birth_date' => trim($_POST['birth_date'] ?? ''),
        ];
        $errors = [];
        $adminCode = trim($_POST['admin_code'] ?? '');
        $adminHash = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();
            $password = $_POST['password'] ?? '';
            $confirmation = $_POST['password_confirmation'] ?? '';

            if ($input['name'] === '' || mb_strlen($input['name']) > 150) {
                $errors['name'] = 'Informe seu nome (até 150 caracteres).';
            }
            if (strlen($input['username']) < 3 || strlen($input['username']) > 40) {
                $errors['username'] = 'Use um nome de usuário com 3 a 40 letras, números, ponto, hífen ou sublinhado.';
            }
            if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($input['email']) > 150) {
                $errors['email'] = 'Informe um e-mail válido.';
            }
            if (strlen($input['cpf']) !== 11) {
                $errors['cpf'] = 'Informe um CPF com 11 números.';
            }

            $date = \DateTime::createFromFormat('!Y-m-d', $input['birth_date']);
            if (!$date || $date->format('Y-m-d') !== $input['birth_date'] || $input['birth_date'] > date('Y-m-d')) {
                $errors['birth_date'] = 'Informe uma data de nascimento válida.';
            }
            if (strlen($password) < 8) {
                $errors['password'] = 'A senha deve ter pelo menos 8 caracteres.';
            } elseif ($password !== $confirmation) {
                $errors['password_confirmation'] = 'As senhas não conferem.';
            }
            if (!$errors && (Auth::emailOrCpfExists($input['email'], $input['cpf']) || Auth::profileExists(0, $input['email'], $input['username']))) {
                $errors['duplicate'] = 'Este e-mail ou CPF já está cadastrado.';
            }

            // Código de administrador (opcional): até 5 erros a cada 15 minutos por navegador
            if ($adminCode !== '') {
                $falhas = array_filter($_SESSION['admin_code_falhas'] ?? [], static fn ($t) => $t > time() - 900);
                if (count($falhas) >= 5) {
                    $errors['admin_code'] = 'Muitas tentativas com código inválido. Aguarde alguns minutos e tente de novo.';
                } else {
                    $adminHash = Auth::hashAdminCode(Auth::normalizeAdminCode($adminCode));
                    try {
                        Auth::ensureAdminCodeTable();
                        $disponivel = Auth::adminCodeAvailable($adminHash);
                    } catch (\Throwable $e) {
                        error_log('[nexos] código de administrador: ' . $e->getMessage());
                        $disponivel = false;
                    }
                    if (!$disponivel) {
                        $falhas[] = time();
                        $errors['admin_code'] = 'Código de administrador inválido ou já utilizado.';
                        $adminHash = null;
                    }
                }
                $_SESSION['admin_code_falhas'] = array_values($falhas);
            }

            if (!$errors) {
                $photo = $this->storePhoto($_FILES['photo'] ?? null, false);
                $id = null;
                try {
                    $id = Auth::createUser($input + ['password' => $password], $adminHash);
                } catch (\DomainException $e) { // alguém usou o código no mesmo instante
                    $errors['admin_code'] = 'Código de administrador inválido ou já utilizado.';
                    if ($photo) {
                        @unlink(__DIR__ . '/../../public/' . $photo);
                    }
                }

                if ($id !== null) {
                    if ($photo) {
                        Auth::updateProfilePhoto($id, $photo);
                        $this->imageStore('persist', $photo); // cópia no banco: aparece em todos os computadores
                    }
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $id,
                        'name' => $input['name'],
                        'username' => $input['username'],
                        'email' => $input['email'],
                        'role' => $adminHash !== null ? 'administrador' : 'usuario',
                        'photo' => $photo,
                    ];
                    unset($_SESSION['admin_code_falhas']);
                    header('Location: ' . url('home/index'));
                    exit;
                }
            }

            http_response_code(422);
        }

        $this->render('auth/register', [
            'title' => 'Criar conta | Nexos',
            'errors' => $errors,
            'old' => $input,
            'adminCode' => $adminCode,
            'csrf' => $this->csrfToken(),
        ]);
    }

    public function logout(): void
    {
        $this->startSession();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido');
        }
        $this->checkCsrf();

        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        header('Location: ' . url('home/index'));
        exit;
    }

    public function photo(): void
    {
        $this->startSession();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido');
        }
        $this->checkCsrf();
        if (empty($_SESSION['user']['id'])) {
            http_response_code(401);
            exit('Faça login para alterar sua foto.');
        }

        $file = $_FILES['photo'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
            $this->photoError('Escolha uma imagem de até 3 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
            $this->photoError('Use uma imagem JPG, PNG ou WEBP válida.');
        }

        $directory = __DIR__ . '/../../public/uploads/avatars';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            $this->photoError('Não foi possível salvar a foto no servidor.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            $this->photoError('Não foi possível salvar a foto no servidor.');
        }

        $relativePath = 'uploads/avatars/' . $filename;
        $fotoAntiga = $_SESSION['user']['photo'] ?? null;
        Auth::updateProfilePhoto((int) $_SESSION['user']['id'], $relativePath);
        $this->imageStore('persist', $relativePath); // cópia no banco: aparece em todos os computadores
        $_SESSION['user']['photo'] = $relativePath;
        if ($fotoAntiga && $fotoAntiga !== $relativePath) {
            $this->imageStore('remove', $fotoAntiga);
        }
        header('Location: ' . url('home/index'));
        exit;
    }

    public function profile(): void
    {
        $this->startSession();
        if (empty($_SESSION['user']['id'])) {
            http_response_code(401);
            exit('Faça login para acessar o perfil.');
        }

        $id = (int) $_SESSION['user']['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();
            $data = [
                'name' => trim($_POST['name'] ?? ''),
                'username' => trim($_POST['username'] ?? ''),
                'email' => strtolower(trim($_POST['email'] ?? '')),
                'cpf' => preg_replace('/\D/', '', $_POST['cpf'] ?? ''),
                'birth_date' => trim($_POST['birth_date'] ?? ''),
                'password' => $_POST['password'] ?? ''
            ];
            $errors = [];

            if ($data['name'] === '' || mb_strlen($data['name']) > 150) $errors[] = 'Informe um nome válido.';
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $data['username'])) $errors[] = 'Nome de usuário inválido (3 a 40 caracteres).';
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Informe um e-mail válido.';
            if (strlen($data['cpf']) !== 11 || Auth::cpfExists($id, $data['cpf'])) $errors[] = 'Informe um CPF válido e ainda não cadastrado.';

            $date = \DateTime::createFromFormat('!Y-m-d', $data['birth_date']);
            if (!$date || $date->format('Y-m-d') !== $data['birth_date'] || $data['birth_date'] > date('Y-m-d')) $errors[] = 'Informe uma data de nascimento válida.';
            if ($data['password'] !== '' && strlen($data['password']) < 8) $errors[] = 'A nova senha deve ter ao menos 8 caracteres.';
            if (!$errors && Auth::profileExists($id, $data['email'], $data['username'])) $errors[] = 'E-mail ou nome de usuário já está em uso.';

            if (!$errors) {
                Auth::updateProfile($id, $data);
                $_SESSION['user']['name'] = $data['name'];
                $_SESSION['user']['email'] = $data['email'];
                $_SESSION['user']['username'] = $data['username'];
                header('Location: ' . url('auth/profile'));
                exit;
            }
        } else {
            $u = Auth::publicProfile($id);

            // Correção: verifica se o perfil foi encontrado antes de acessar seus campos.
            if (!$u) {
                unset($_SESSION['user']);
                header('Location: ' . url('auth/login'));
                exit;
            }

            $data = [
                'name' => $u['nome_pessoa'],
                'username' => $u['nome_usuario'],
                'email' => $u['email'],
                'cpf' => $u['cpf'],
                'birth_date' => $u['dt_nasc']
            ];
        }

        $history = Auth::activityHistory($id);
        $set = array_flip(Auth::activityDates($id));
        $streak = 0;
        $day = new \DateTimeImmutable('today');

        if (isset($set[$day->format('Y-m-d')]) || isset($set[$day->modify('-1 day')->format('Y-m-d')])) {
            if (!isset($set[$day->format('Y-m-d')])) $day = $day->modify('-1 day');
            while (isset($set[$day->format('Y-m-d')])) {
                $streak++;
                $day = $day->modify('-1 day');
            }
        }

        $this->render('auth/profile', [
            'title' => 'Meu perfil | Nexos',
            'csrf' => $this->csrfToken(),
            'profile' => $u ?? Auth::publicProfile($id),
            'data' => $data,
            'errors' => $errors ?? [],
            'history' => $history,
            'streak' => $streak,
            'totalPoints' => Auth::totalPoints($id)
        ]);
    }

    public function view(string $id = ''): void
    {
        $profile = Auth::publicProfile((int) $id);
        if (!$profile) {
            http_response_code(404);
            exit('Perfil não encontrado.');
        }
        $this->render('auth/public_profile', [
            'title' => 'Perfil de ' . $profile['nome_pessoa'] . ' | Nexos',
            'profile' => $profile
        ]);
    }

    public function deleteAccount(): void
    {
        $this->startSession();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user']['id'])) {
            http_response_code(401);
            exit('Ação não autorizada.');
        }
        $this->checkCsrf();

        if (!password_verify($_POST['password'] ?? '', Auth::findByEmail($_SESSION['user']['email'])['senha'] ?? '')) {
            http_response_code(422);
            exit('Senha incorreta.');
        }

        Auth::deleteAccount((int) $_SESSION['user']['id']);
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('home/index'));
        exit;
    }

    private function photoError(string $message): void
    {
        $_SESSION['photo_error'] = $message;
        header('Location: ' . url('home/index'));
        exit;
    }

    private function imageStore(string $method, string $path): void
    {
        $service = 'App\\Services\\ImageStore';
        if (class_exists($service) && is_callable([$service, $method])) {
            call_user_func([$service, $method], $path);
        }
    }

    private function storePhoto(?array $file, bool $required): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) $this->photoError('Escolha uma imagem de até 3 MB.');
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
            $this->photoError('Escolha uma imagem de até 3 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($ext[$mime]) || @getimagesize($file['tmp_name']) === false) {
            $this->photoError('Use uma imagem JPG, PNG ou WEBP válida.');
        }

        $directory = __DIR__ . '/../../public/uploads/avatars';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            $this->photoError('Não foi possível salvar sua foto.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            $this->photoError('Não foi possível salvar sua foto.');
        }

        return 'uploads/avatars/' . $filename;
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    private function checkCsrf(): void
    {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Token inválido. Atualize a página e tente novamente.');
        }
    }

    private function render(string $view, array $viewData = []): void
    {
        $base = __DIR__ . '/../Views/';
        extract($viewData, EXTR_SKIP);
        ob_start();
        require $base . $view . '.php';
        $content = (string) ob_get_clean();
        require $base . 'layouts/main.php';
    }
}