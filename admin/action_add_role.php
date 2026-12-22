<?php
// AÇÃO: adiciona um papel (membro, treinador, nutricionista ou administrador) a um utilizador.
// Nunca escreve HTML.
//ABRE PHP, TIPAGEM ESTRITA, CARREGA AUTENTICACAO E HELPERS, VALIDACAO CSRF, EXIGE ADMIN, BLOQUEIA PEDIDOS QUE NAO SEJAM POST, VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/roles.php');
}

verifyCsrf();

$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT); //LE USER_ID DO POST E VALIDA SE É UM INTEIRO VALIDO
$role   = (string) ($_POST['role'] ?? ''); //LE ROLE DO POST E FORCA PARA STRING

if ($userId === false) { //SE O ID NAO FOR INTEIRO VALIDO REGISTA MENSAGEM DE ERRO E VOLTA A LISTAGEM SEM PARAMETRO DE UTILIZADOR
    addMessage('error', 'Utilizador inválido.');
    redirect('/admin/roles.php');
}

$backUrl = '/admin/roles.php?user=' . $userId; //CONTROI O URL DE RETORNO MANTENDO O UTILIZADOR SELECIONADO

// VERIFICA ESTRITAMENTE SE $ROLE É UM DOS 4 PAPEIS PERMITIDOS
if (!in_array($role, ['member', 'trainer', 'nutritionist', 'admin'], true)) {
    addMessage('error', 'Papel inválido.'); //MENSAGEM SE ERRO CASO SE FORJE OUTRO VALOR
    redirect($backUrl); //REDIRECIONA DE VOLTA PARA O UTILIZADOR ATUAL
}

$db = getDatabaseConnection(); //LIGACAO PDO A BD

// O utilizador tem de existir.
$check = $db->prepare('SELECT 1 FROM User WHERE id = ?'); //PREPARA CONSULTA PARAMETRIZADA PARA CONFIRMAR QUE O UTILIZADOR EXISTE
$check->execute([$userId]); //EXECUTA CONSULTA COM ID
if ($check->fetchColumn() === false) { //SE NAO ENCONTRAR NENHUMA LINHA REGISTA O ERRO E DEIXA MENSAGEM E REDIRECIONA
    addMessage('error', 'O utilizador não existe.');
    redirect('/admin/roles.php');
}

// Se já tem o papel, não fazemos nada (userHasRole vem do auth.php). EVITA DUPLICAR O PAPEL NA RESPETIVA TABELA
if (userHasRole($userId, $role)) { //CONSULTA SE O UTILIZADOR JA PASSUI ESSE PAPEL
    addMessage('error', 'O utilizador já tem este papel.'); //MENSAGEM E REDIRECIONA SEM INSERIR
    redirect($backUrl);
}

try { //ABRE BLOCO DE INSERCAO NA BD
    if ($role === 'member') { //RAMO PARA ADICIONAR MEMBRO
        // A data de registo é a de hoje.
        $stmt = $db->prepare('INSERT INTO Member (id, registration_date) VALUES (?, ?)'); //PREPARA INSERT EM MEMBER
        $stmt->execute([$userId, date('Y-m-d')]); //INSERE ID E DATA ATUAL

    } elseif ($role === 'admin') { //RAMO PARA ADICIONAR ADMINISTRADOR
        $stmt = $db->prepare('INSERT INTO Administrator (id) VALUES (?)'); //PREPARA O INSERT EM ADMINISTRADOR
        $stmt->execute([$userId]); //INSERE O ID DO UTILIZADOR

    } else { //RAMO PARA TRAINER E NUTRICIONIST (PRECISAM DE CAMPOS EXTRA)
        // Treinador e nutricionista: especialização e biografia são obrigatórias (NOT NULL).
        $specialization = trim((string) ($_POST['specialization'] ?? '')); //LIMPA ESPACOS DE ESPECIALIZACAO E BIBLIOGRAFIA
        $biography      = trim((string) ($_POST['biography'] ?? ''));

        if ($specialization === '' || strlen($specialization) > 100 //VE SE A ESPECIALIZACAO TA VAZIA U EXCEDE OS 100 E BIBIOGRAFIA IGUAL MAS PARA 1000
            || $biography === '' || strlen($biography) > 1000) {
            addMessage('error', 'Indique a especialização (máx. 100) e a biografia (máx. 1000).'); //MENSAGEM DE ERRO
            redirect($backUrl); //VOLTA AO ECRA DO UTILIZADOR
        }

        // As duas tabelas têm as mesmas colunas, mas o nome da tabela não pode ir num "?",
        // por isso escrevemos as duas queries à mão (nunca juntamos texto do utilizador ao SQL).
        if ($role === 'trainer') { //SE FOR TREINADOR PREPARA O INSERT EM TRAINER
            $stmt = $db->prepare('INSERT INTO Trainer (id, specialization, biography) VALUES (?, ?, ?)');
        } else { //SE FOR NUTRICIONISTA PREPARA O INSERT EM NUTRICIONIST
            $stmt = $db->prepare('INSERT INTO Nutritionist (id, specialization, biography) VALUES (?, ?, ?)');
        }
        $stmt->execute([$userId, $specialization, $biography]); //EXECUTA A INSERCAO COM OS VALORES PARAMETRIZADOS
    }
    addMessage('success', 'Papel adicionado.'); //MENSAGEM DE SUCESSO
} catch (PDOException $ex) { //CAPTURA FALHAS DE BD
    addMessage('error', 'Não foi possível adicionar o papel.'); //MENSAGEM DE ERRO
}

redirect($backUrl); //REDIRECIONA