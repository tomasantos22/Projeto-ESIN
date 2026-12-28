<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';

// Criar variáveis para armazenar erros e valores do formulário de registo
$errors = [];
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Verificar se o formulário foi submetido através do método POST

    verifyCsrf();

    // Recolher os dados introduzidos no formulário
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Verificar se os dados recebidos são strings
    $name = is_string($name) ? trim($name) : ''; // trim() remove espaços em branco no início e no fim da string
    $email = is_string($email) ? strtolower(trim($email)) : ''; // Converte o email para minúsculas
    $phone = is_string($phone) ? trim($phone) : '';
    $password = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

    // Verifica se o nome está vazio ou se excede 100 caracteres
    // || operador lógico "ou"
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Por favor, introduza um nome válido.';
    }

    // Verifica se o email tem um formato reconhecido como válido e se não excede 254 caracteres
    // filter_var() é uma função que valida e filtra dados e FILTER_VALIDATE_EMAIL é uma constante predefinida do php
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 254
    ) {
        $errors[] = 'Por favor, introduza um email válido.';
    }

    // O telefone é opcional; só aceita algarismos, espaços e "+" (máximo 30 caracteres)
    // preg_match() verifica se o texto segue um padrão em que ^ é o início, $ o fim e * permite zero ou mais caracteres
    if (!preg_match('/^[0-9 +]*$/', $phone) || strlen($phone) > 30) {
        $errors[] = 'O número de telefone é inválido.';
    }

    // Verifica se a palavra-passe tem pelo menos 8 caracteres
    if (strlen($password) < 8) {
        $errors[] = 'A palavra-passe deve ter pelo menos 8 caracteres.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'As palavras-passe não coincidem.';
    }

    // Verificar se existem erros antes de registar o utilizador na base de dados
    if (empty($errors)) {

        $db = getDatabaseConnection();

        try {

            // Verifica se o email já está registado na base de dados
            $stmt = $db->prepare(
                'SELECT id FROM User WHERE email = ?' // Espaço reservado (placeholder) para o email do utilizador que está a tentar registar-se ($email)
            );

            $stmt->execute([$email]);

            if ($stmt->fetch()) { // Se encontrar um utilizador com aquele email, devolve os dados da linha, se não encontrar nenhum, devolve false

                $errors[] = 'Este email já está registado.';

            } else {

                // Transformar a palavra-passe do utilizador num hash seguro antes de guardar na base de dados
                $passwordHash = password_hash( // password_hash() é uma função predifinida do php que cria um hash seguro da palavra-passe
                    $password,
                    PASSWORD_DEFAULT // PASSWORD_DEFAULT é uma constante predefinida do php que indica o algoritmo de hashing a ser usado (atualmente bcrypt)
                );

                // Começar uma transação que é um conjunto de operações que devem ser tratadas como uma única unidade na base de dados
                $db->beginTransaction();

                // Guardar os dados do utilizador na tabela User
                $stmt = $db->prepare(
                    'INSERT INTO User (name, phone, email, password_hash)
                     VALUES (?, ?, ?, ?)' // Espaços reservados (placeholders) para os dados do utilizador que está a tentar registar-se ($name, $phone, $email, $passwordHash)
                );

                $stmt->execute([
                    $name,
                    $phone !== '' ? $phone : null, // Se o número de telefone estiver vazio, guarda null na base de dados
                    $email,
                    $passwordHash
                ]);

                // Obter o ID do utilizador recém-criado
                $userId = (int) $db->lastInsertId();

                // Guardar o ID do utilizador na tabela Member com a data de registo
                $stmt = $db->prepare(
                    'INSERT INTO Member (id, registration_date)
                     VALUES (?, ?)'
                );

                $stmt->execute([
                    $userId,
                    date('Y-m-d')
                ]);

                // Commit - confirma a transação para guardar as alterações na base de dados
                $db->commit();

                // Adicionar uma mensagem de sucesso à sessão
                addMessage(
                    'success',
                    'Sucesso no registo! Agora pode iniciar sessão.'
                );

                // Redirecionar o utilizador para a página de login
                redirect('/login.php');

                }

                } catch (PDOException $e) {
                    // Se ocorrer um erro durante a transação, desfaz todas as alterações feitas na base de dados
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }

                    // Registar o erro no log do servidor para análise posterior
                    error_log($e->getMessage());

                    $errors[] = 'O registo não pôde ser concluído. Por favor, tente novamente.';
        }
    }
}
?>

<?php
$pageTitle = 'Registo';
require_once __DIR__ . '/templates/header.php';
?>

<?php 
// Mostrar mensagens de erro se existirem
if (!empty($errors)): ?> 
<?php foreach ($errors as $error): ?>
    <p class="error">
        <?= e($error) ?>
    </p>
    <?php endforeach; ?>
    <?php endif; ?>

<h1>Criar conta</h1>

<!-- Início do formulário HTML, através do método POST, 
os dados do formulário serão enviados para a página register.php -->
<!-- value guarda o valor do nome introduzido pelo utilizador no formulário,
para que se mantenha preenchido caso haja erros -->

<form method="POST" action="/register.php">

    <?php csrfField(); ?>
    
    <div>
        <label for="name">Nome</label> <!-- Criar etiqueta -->
        <input
            type="text"
            id="name"
            name="name"
            value="<?= e($name) ?>" 
            maxlength="100"
            required
        >
    </div>

    <div>
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            maxlength="254"
            required
        >
    </div>

    <div>
        <label for="phone">Telefone</label>
        <input
            type="tel"
            id="phone"
            name="phone"
            value="<?= e($phone) ?>"
            maxlength="30"
        >
    </div>

    <div>
        <label for="password">Palavra-passe</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            required
        >
    </div>

    <div>
        <label for="confirm_password">Confirmar Palavra-passe</label>
        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            required
        >
    </div>

    <button type="submit">Registar</button>
</form>

<p>
    Já tem uma conta?
    <a href="/login.php">Iniciar sessão aqui</a>
</p>

<?php require_once __DIR__ . '/templates/footer.php'; ?>