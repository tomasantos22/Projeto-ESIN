<?php
// VISTA: perfis de treinadores e nutricionistas. Só MOSTRA dados.
// Quem altera é action_save_staff_profile.php.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, CARREGA HELPERS CSRF, EXIGE PERFIL ADMIN, ABRE LIGAÇÃO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Treinadores e nutricionistas: o nome e o email estão em User e a especialização e a biografia
// na tabela do papel (o id é o mesmo nas duas), por isso fazemos um JOIN em cada query.
$trainers = $db->query( //CONSULTA DIRETA, SEM INPUT DO UTILIZADORM PARA LISTAR TREINADORES
//SELECIONA IDENTIFICAÇÃO. CPNTACTO E CAMPOS DE PERFIL DO TREINADOR
//JUNTA TRAINER E USER PELA CHAVE PARTILHADA
//ORDENA ALFABETICAMENTE POR NOME
//GUARDA TODOS OS TREINADORES DEVOLVIDOS
    'SELECT u.id, u.name, u.email, t.specialization, t.biography
     FROM Trainer t JOIN User u ON u.id = t.id
     ORDER BY u.name'
)->fetchAll();

$nutritionists = $db->query( //EXECUTA CONSULTA DIRETA PARA LISTAR NUTRICIONISTAS
//SELECIONA IDENTIFICAÇÃO, CONTACTO E CAMPOS DE PERFIL DO NUTRICIONISTA
//JUNTA NUTRICIONIST A USER PELA CHAVE PARTILHADA
//ORDENA ALFABETICAMENTE
//GUARDA TODOS OS NUTRICIONISTAS DEVOLVIDOS
    'SELECT u.id, u.name, u.email, n.specialization, n.biography
     FROM Nutritionist n JOIN User u ON u.id = n.id
     ORDER BY u.name'
)->fetchAll();

// Modo de edição: /admin/profiles.php?role=trainer&user=3
// O papel só pode ser "trainer" ou "nutritionist" (lista branca); o utilizador tem de ter esse papel.
$editRole = $_GET['role'] ?? ''; //LÊ ROLE DO GET OU STRING VAZIA
$editUserId = filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT);//VALIDA USER DO GET COMO INTEIRO
$editProfile = null;//INICIALIZA O PERFIL EM EDIÇÃO COMO NULL

if (in_array($editRole, ['trainer', 'nutritionist'], true) && $editUserId !== false && $editUserId !== null) { //SÓ ENTRA EM MODO DE EDIÇÃO SE O PAPEL FOR VÁLIDO E O ID FOR UM INTEIRO 
    // O nome da tabela não pode ir num "?", por isso escolhemos entre duas queries fixas.
    if ($editRole === 'trainer') { //RAMO PARA CARREGAR DADOS DO TREINADOR
        $stmt = $db->prepare(//PREPARA CONSULTA PARAMEETRIZADA
        //SELECIONA DADOS DO PERFIL A EDITAR
        //FILTRA PELO ID PEDIDO
            'SELECT u.id, u.name, t.specialization, t.biography
             FROM Trainer t JOIN User u ON u.id = t.id WHERE t.id = ?'
        );
    } else { //RAMO PARA CARREGAR DADOS DO NUTRICIONISTA
        $stmt = $db->prepare( //PREPARA CONSULTA PARAMETRIZADA
        //SELECIONA DADOS DO PERFIL A EDITAR
        //FILTRA PELO ID PEDIDO
            'SELECT u.id, u.name, n.specialization, n.biography
             FROM Nutritionist n JOIN User u ON u.id = n.id WHERE n.id = ?'
        );
    }
    $stmt->execute([$editUserId]); //EXECUTA O ID VÁLIDO
    $editProfile = $stmt->fetch() ?: null;//GUARDA O REGISTO OU NULL SE NÃO EXISTIR 
}

$roleLabels = ['trainer' => 'treinador', 'nutritionist' => 'nutricionista']; //MAPA DE RÓTULOS

// ---------------------------------------------------------------
// HTML
// ---------------------------------------------------------------
$pageTitle = 'Perfis'; //TITULO
require __DIR__ . '/../templates/admin_header.php'; //CABEÇALHO COMUM DA AREA DE ADMINISTRAÇÃO
?>

<h1>Perfis de treinadores e nutricionistas</h1>  <!-- TITULO PRINCIPAL -->
<p class="admin-note">Edita a especialização e a biografia. Para dar ou retirar o papel, usa "Papéis".</p>  <!-- NOTA SOBRE SEPARAÇÃO DE RESPONSABILIDADES -->

<?php if ($editProfile): ?>  <!-- SO RENDERIZA O CARTÃO DE EDIÇÃO SE UM PERFIL VÁLIDO FOR CARREGADO -->
<section class="admin-card">  <!-- CONTENTOR EM FORMATO DE CARTÃO PARA O FORMULÁRIO -->
    <h2>Editar perfil de <?= e($editProfile['name']) ?> (<?= e($roleLabels[$editRole]) ?>)</h2>  <!-- CABEÇALHO COM NOME E PAPEL ESCAPADOS CONTRA XSS -->

    <form method="post" action="/admin/action_save_staff_profile.php">  <!-- SUBMETE POR POST PARA ACTION SAVE STAFF PROFILE -->
        <?php csrfField(); ?>  <!-- INSERE TOKEN CSRF -->
        <input type="hidden" name="user_id" value="<?= (int) $editProfile['id'] ?>">  <!-- INSERE ID NUMÉRICO DO UTILIZADOR ALVO -->
        <input type="hidden" name="role" value="<?= e($editRole) ?>"> <!-- ENVIA O PAPEL VALIDADO (TRAINER OU NUTRICIONIST) -->

        <div class="admin-fields">  <!-- CONTENTOR DE AGRUPAMENTO -->
            <div class="admin-field">  <!-- CONTENTOR DO CAMPO DE ESPECIALIZAÇÃO -->
                <label for="specialization">Especialização</label>  <!-- RÓTULO ASSOCIADO AO INPUT-->
                <input id="specialization" name="specialization" maxlength="100" required
                       value="<?= e($editProfile['specialization']) ?>">  <!-- CAMPO OBRIGATORIO COM MAX 100 CARACTERES E VALOR INICIAL ESCAPADO CONTRA XSS -->
            </div>
        </div>
        <div class="admin-fields">  <!-- CONTENTOR DE AGRUPAMENTO -->
            <div class="admin-field"> <!-- CONTENTOR DO CAMPO DE BIOGRAFIA -->
                <label for="biography">Biografia</label>  <!-- RÓTULO ASSOCIADO Á TEXTAREA -->
                <textarea id="biography" name="biography" rows="5" maxlength="1000" required><?= e($editProfile['biography']) ?></textarea>  <!-- AREA DE TEXTO OBRIGATORIA MAX 1000 CARCTERERES ESCAPADA CONTRA XSS -->
            </div>
        </div>

        <button class="admin-button" type="submit">Guardar</button>  <!-- BOTAO DE SUBMISSAO -->
        <a class="admin-button admin-button-secondary" href="/admin/profiles.php">Cancelar</a>  <!-- CANCELA A EDIÇAO E LIMPA OS PARÂMETROS GET -->
    </form>
</section>
<?php endif; ?>

<section class="admin-section">  <!-- SECÇÃO DA TABELA DOS TREINADORES -->
    <h2>Treinadores</h2>  <!-- TITULO DA SECÇÃO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"> <!-- ABRE A TABELA DE TREINADORES -->
            <tr><th>Nome</th><th>Email</th><th>Especialização</th><th>Biografia</th><th></th></tr>  <!-- CABEÇALHO DAS 5 COLUNAS -->
            <?php foreach ($trainers as $person): ?> <!-- CICLO POR CADA TREINADOR -->
                <tr>
                    <td><?= e($person['name']) ?></td>  <!-- NOME ESCAPADO -->
                    <td><?= e($person['email']) ?></td> <!-- EMAIL ESCAPADO -->
                    <td><?= e($person['specialization']) ?></td> <!-- ESPECIALIZAÇÃO ESCAPADA -->
                    <td><?= e($person['biography']) ?></td> <!-- BIOGRAFIA ESCAPADA -->
                    <td class="admin-actions">  <!-- COLUNA DE AÇÕES -->
                        <a class="admin-button admin-button-small" 
                           href="/admin/profiles.php?role=trainer&amp;user=<?= (int) $person['id'] ?>">Editar</a>  <!-- LINK COM BOTÃO; ABRE O MODO DE EDIÇÃO PARA ESTE TREINADOR -->
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainers): ?>  <!-- SE NÃO HOUVER TREINADORES MOSTRA MENSAGEM VAZUA A OCUPAR AS 5 COLUNAS -->
                <tr><td colspan="5" class="admin-empty">Ainda não há treinadores.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section">  <!-- SECÇÃO DA TABELA DE NUTRICIONISTAS -->
    <h2>Nutricionistas</h2>  <!-- TITULO DOS NUTRICIONISTAS -->
    <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"> <!-- ABRE TABELA DE NUTRICIONISTAS -->
            <tr><th>Nome</th><th>Email</th><th>Especialização</th><th>Biografia</th><th></th></tr>  <!-- CABEÇALHO COM 5 COLUNAS -->
            <?php foreach ($nutritionists as $person): ?> <!-- CICLO POR CADA NUTRICIONISTA -->
                <tr>
                    <td><?= e($person['name']) ?></td>  <!-- NOME ESCAPADO -->
                    <td><?= e($person['email']) ?></td>  <!-- EMAIL ESCAPADO -->
                    <td><?= e($person['specialization']) ?></td>  <!-- ESPECIALIZAÇÃO ESCAPADA -->
                    <td><?= e($person['biography']) ?></td>  <!-- BIOGRAFIA ESCAPADA -->
                    <td class="admin-actions">  <!-- COLUNA DE AÇÕES -->
                        <a class="admin-button admin-button-small"
                           href="/admin/profiles.php?role=nutritionist&amp;user=<?= (int) $person['id'] ?>">Editar</a>  <!-- LINK COMO BOTÃO, ABRE O MODO DE EDIÇÃO PARA ESTE NUTRICIONISTA -->
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$nutritionists): ?>  <!-- SE NÃO HOUVER NUTRICIONISTAS MOSTRA MENSAGEM VAZIA A OCUPAR AS 5 COLUNAS -->
                <tr><td colspan="5" class="admin-empty">Ainda não há nutricionistas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>