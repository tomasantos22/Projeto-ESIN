<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Criar variáveis para armazenar erros e valores do formulário de login
$error = '';
$email = '';

// Verifica se o utilizador já tem sessão iniciada e redireciona para o dashboard(painel visual) correspondente
if (isLoggedIn()) {
    if (currentUserHasRole('admin')) {
        redirect('/admin/dashboard.php');
    } elseif (currentUserHasRole('trainer')) {
        redirect('/trainer/dashboard.php');
    } elseif (currentUserHasRole('nutritionist')) {
        redirect('/nutritionist/dashboard.php');
    } elseif (currentUserHasRole('member')) {
        redirect('/member/dashboard.php');
    } else { // Se o utilizador não tiver um papel atribuído, termina a sessão
        logoutUser();
    }
}

// Verifica se o formulário do login foi submetido através do método POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf(); // Verifica se o token CSRF enviado pelo formulário é válido

    // Recolher o email introduzido no formulário
    // ?? serve para dar um valor de reserva caso o da esquerda não exista (ou seja null)
    $email = $_POST['email'] ?? ''; // Usa o email enviado pelo formulário; se não existir, usa texto vazio

    if (is_string($email)) {
        $email = strtolower(trim($email)); // Remove espaços e passa para minúsculas
    } else {
        $email = ''; // Não é texto: fica vazio
    }

    // Recolher a palavra-passe introduzida no formulário
    $password = $_POST['password'] ?? '';

    if (!is_string($password)) {
        $password = ''; // Não é texto: fica vazia
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) || // Verifica se o email tem um formato válido
        $password === '' // Verifica se a palavra-passe está vazia
    ) {
        $error = 'Email ou palavra-passe inválidos.';
    } else {

        $userId = checkCredentials($email, $password); // Verifica se as credenciais do utilizador são válidas (estão na base de dados) e retorna o ID do utilizador se forem válidas, caso contrário retorna null

        if ($userId !== null) { //Verifica se o ID do utilizador não é nulo, ou seja, se as credenciais são válidas
            loginUser($userId); // Inicia a sessão do utilizador autenticado, utilizando o seu ID

            if (currentUserHasRole('admin')) {
                redirect('/admin/dashboard.php');
            } elseif (currentUserHasRole('trainer')) {
                redirect('/trainer/dashboard.php');
            } elseif (currentUserHasRole('nutritionist')) {
                redirect('/nutritionist/dashboard.php');
            } elseif (currentUserHasRole('member')) {
                redirect('/member/dashboard.php');
            } else {
                logoutUser(); 
                $error = 'A sua conta não tem um papel atribuído.';
            }
        } else { // Se as credenciais forem inválidas
            $error = 'Email ou palavra-passe inválidos.';
        }
    }
}

$pageTitle = 'Iniciar sessão';
require_once __DIR__ . '/templates/header.php';

// Apresentar mensagens temporárias ao utilizador, como mensagens de sucesso, erro ou aviso no HTML
foreach (takeMessages() as $message): ?>
    <p class="<?= e($message['type']) ?>">
        <?= e($message['text']) ?>
    </p>
<?php endforeach; ?>

<?php
// Mostrar mensagens de erro se existirem no HTML
if ($error !== ''): ?>
    <p class="error"> 
        <?= e($error) ?>
    </p>
<?php endif; ?>

<h1>Iniciar sessão</h1>

<?php // Os dados são enviados por POST para login.php; o value mantém o email preenchido em caso de erro ?>

<form method="POST" action="/login.php">

    <?php csrfField(); ?>

    <div>
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            required
        >
    </div>

    <div>
        <label for="password">Palavra-passe</label>
        <input
            type="password"
            id="password"
            name="password"
            required
        >
    </div>

    <button type="submit">Entrar</button>
</form>

<p>
    Não tem uma conta?
    <a href="/register.php">Registe-se aqui</a>
</p>

<?php require_once __DIR__ . '/templates/footer.php'; ?>