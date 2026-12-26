<?php
// VISTA: perfil do treinador. Só MOSTRA dados. Quem altera é action_save_profile.php.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICACAO E HELPERS, CARREGA HELPERS CSRF, GARANTE QUE SO UTILIZADORES COM PAPEL TRAINER PODEM ACEDER, ABRE LIGACAO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');
$db = getDatabaseConnection();

// Cada treinador só vê e edita o seu próprio perfil (o id vem da sessão, nunca do formulário).
$stmt = $db->prepare( //PREPARA CONSULTA PARAMETRIZADA DO PERFIL
//BUSCA OS DADOS GERAIS (USER) E OS ESPECIFICOS (TRAINER)
//TABELA DE BASE DOS TREINADORES
//JUNTA USER PELO MESMO  ID PARA OBTER NOME, EMAIL E TELEFONE
//FILTRA APENAS O TREINADOR COM SESSAO INICIADA
    'SELECT u.name, u.email, u.phone, t.specialization, t.biography 
     FROM Trainer t
     JOIN User u ON u.id = t.id
     WHERE t.id = ?'
);
$stmt->execute([currentUserId()]); //EXECUTA PASSANDO DIRETAMENTE O ID DA SESSAO
$profile = $stmt->fetch(); //GUARDA A LINHA DO PERFIL NUM ARRAY ASSOCIATIVO

$pageTitle = 'Perfil'; //TITULO DA PAGINA PARA O CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //CABEÇALHO COMUM DE STAFF
?>

<!-- HTML -->
<h1>O meu perfil</h1> <!-- TITULO PRINCIPAL DA PAGINA -->
<p class="admin-note"> <!-- ABRE LINHA DE INFORMAÇAO DE CONTACTO DO UTILIZADOR -->
    <?= e($profile['name']) ?> &middot; <?= e($profile['email']) ?> <!-- MOSTRA O NOME E EMAIL ESCAPADOS CONTRA XSS, SEPARADOS POR UM PONTO -->
    <?php if ($profile['phone']): ?> &middot; <?= e($profile['phone']) ?><?php endif; ?> <!-- SO MOSTRA O TELEFONE SE EXISTIR VALOR NA BD -->
</p>

<section class="admin-card"> <!-- CONTENTOR EM FORMATO DE CARTAO PARA FORMULARIO -->
    <h2>Especialização e biografia</h2> <!-- SUBTITULO DA SECCAO EDITAVEL -->

    <form method="post" action="/trainer/action_save_profile.php"> <!-- FORMULARIO POST QUE ENVIA OS DADOS PARA SAVE PROFILE (NAO ENVIA O ID OCULTO PORQUE O ACTION TAMBEM O LE DA SESSAO) -->
        <?php csrfField(); ?> <!-- CAMPO OCULTO COM TOKEN CSRF -->

        <div class="admin-fields"> <!-- CONTENTOR DE AGRUPAMENTO DE CAMPOS -->
            <div class="admin-field">  <!-- CONTENTOR DO CAMPO DE ESPECIALIZAÇAO -->
                <label for="specialization">Especialização</label> <!-- ROTULO LIGADO AO INPUT PELO ID-->
                <input id="specialization" name="specialization" maxlength="100" required 
                       value="<?= e($profile['specialization']) ?>"> <!-- CAMPO DE TEXTO OBRIGATORIO MAX 100 CARACTERES; PRÉ-PREECHE COM A ESPECIALIZACAOA TUAL ESCAPADA CONTRA XSS -->
            </div>
        </div>
        <div class="admin-fields"> <!-- CONTENTOR DE AGRUPAMENTO -->
            <div class="admin-field"> <!-- CONTENTOR CAMPO DE BIOGRAFIA -->
                <label for="biography">Biografia</label> <!-- ROTULO LIGADO A TEXTAREA -->
                <textarea id="biography" name="biography" rows="6" maxlength="1000" required><?= e($profile['biography']) ?></textarea> <!-- AREA DE TEXTO OBRIGATORIO MAX 100. PRE PREENCHIDA COM BIOGRAFIA ATUAL ESCAPADA -->
            </div>
        </div>

        <button class="admin-button" type="submit">Guardar</button> <!-- BOTAO DE SUBMISSAO DO FORMULARIO-->
    </form>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>