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

    $email = strtolower(trim($_POST['email'] ?? '')); // Recolher o email introduzido no formulário
    $password = $_POST['password'] ?? ''; // Recolher a palavra-passe introduzida no formulário

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) || // Verifica se o email tem um formato válido
        !is_string($password) || // Verifica se a palavra-passe é uma string
        $password === '' // Verifica se a palavra-passe está vazia
    ) {
        $error = 'Invalid email or password.';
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
                $error = 'Your account has no assigned role.';
            }
        } else { // Se as credenciais forem inválidas
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login - Gym Management';
require_once __DIR__ . '/templates/header.php';

foreach (takeMessages() as $message): ?>
    <p class="<?= e($message['type']) ?>">
        <?= e($message['text']) ?>
    </p>
<?php endforeach; ?>

<h1>Login</h1>

<?php if ($error !== ''): ?>
    <p class="error">
        <?= e($error) ?>
    </p>
<?php endif; ?>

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
        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            required
        >
    </div>

    <button type="submit">Login</button>
</form>

<p>
    Don't have an account?
    <a href="/register.php">Register here</a>
</p>

<?php require_once __DIR__ . '/templates/footer.php'; ?>