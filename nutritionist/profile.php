<?php
// VISTA: perfil do nutricionista. Só MOSTRA dados. Quem altera é action_save_profile.php.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, CARREGA HELPERS CSRF, EXIGE PAPEL NUTRICIONISTA, ABRE LIGACAO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('nutritionist');
$db = getDatabaseConnection();

// Cada nutricionista só vê e edita o seu próprio perfil (o id vem da sessão, nunca do formulário).
$stmt = $db->prepare( //PREPARA A CONSULTA PARAMETRIZADA DO PERFIL
//VAI BUSCAR OS DADOS GERAIS (USER) E ESPECIFICOS (NUTRICIONIST)
//TABELA BASE DOS NUTRICIONISTA
//JUNTA USER PELO MESMO ID PARA OBTER NOME, EMAIL E TELEFONE
//FILTRA APENAS O NUTRICIONISA COM SESSAO INICIADA
    'SELECT u.name, u.email, u.phone, n.specialization, n.biography
     FROM Nutritionist n
     JOIN User u ON u.id = n.id
     WHERE n.id = ?'
);
$stmt->execute([currentUserId()]); //EXECUTA PASSANDO DIRETAMENTE O ID DA SESSAO
$profile = $stmt->fetch(); //GUARDA A LINHA DO PERFIL NUM ARRAY ASSOCIATIVO

$pageTitle = 'Perfil'; //DEFINE TITULO DA PAGINA PARA CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //INCLUI  CABEÇALHO COMUM DE STAFF
?>
<!-- HTML -->
<h1>O meu perfil</h1> <!-- TITULO PRINCIPAL DA PAGINA -->
<p class="admin-note"> <!-- ABRE LINHA DE INFORMACAO DE CONTACTO DO UTILIZADOR -->
    <?= e($profile['name']) ?> &middot; <?= e($profile['email']) ?> <!-- MOSTRA NOME E EMAIL ESCAPADO CONTRA XSS, SEPARADOS POR UM PONTO -->
    <?php if ($profile['phone']): ?> &middot; <?= e($profile['phone']) ?><?php endif; ?> <!-- SO MOSTRA O TELEFONE SE EXISTIR VALOR NA BASE DE DADOS, ESCAPANDO COM E()-->
</p>

<section class="admin-card"> <!-- CONTENTOR EM FORMATO CARTAO PARA FORMULARIO -->
    <h2>Especialização e biografia</h2> <!-- SUBTITULO DA SECCAO EDITAVEL -->

    <!-- FORMULARIO POST QUE ENVIA DADOS PARA ACTION SAVE PROFILE(SEM USER_ID OCULTO PORQUE O ACTION LÊ DA SESSAO) -->
    <form method="post" action="/nutritionist/action_save_profile.php">
        <?php csrfField(); ?> <!-- CAMPO OCULTO COM TOKEN CSRF -->

        <div class="admin-fields"> <!-- CONTENTOR DE AGRUPAMENTO DE CAMPOS -->
            <div class="admin-field"><!-- CONTENTOR DO CAMPO DE ESPECIALIZACAO -->
                <label for="specialization">Especialização</label> <!-- ROTULO LIGADO AO INPUT PELO ID -->
                <input id="specialization" name="specialization" maxlength="100" required 
                       value="<?= e($profile['specialization']) ?>"> <!-- CAMPO DE TEXTO OBRIGATORIO DE MAX 100 CARACTERES. PRE PREENCHE COM A ESPECIALIZACAO ATUAL ESCAPADA CONTRA XSS -->
            </div>
        </div>
        <div class="admin-fields"> <!-- NOVO CONTENTOR DE AGRUPAMENTO -->
            <div class="admin-field"><!-- CONTENTOR CAMPPO DE BIOGRAFIA -->
                <label for="biography">Biografia</label> <!-- ROTULO LIGADO A TEXT AREA -->
                <textarea id="biography" name="biography" rows="6" maxlength="1000" required><?= e($profile['biography']) ?></textarea> <!-- AREA DE TEXTO OBRIGATORIA MAX 1000 CARACTERES, PRE PREENCHIDA COM BIOGRAFIA ATUAL ESCAPADA -->
            </div>
        </div>

        <button class="admin-button" type="submit">Guardar</button>
    </form>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>