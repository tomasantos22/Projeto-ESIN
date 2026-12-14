<?php
// AÇÃO: elimina um equipamento. Nunca escreve HTML.
//ABRE PHP EM MODO ESTRITO, CARREGA AUTH E CSRF, EXIGE ADMI, CONFIRMA QUE O PEDIDO VEIO DO POST E VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/equipment.php');
}

verifyCsrf();

//LE E VALIDA O ID COMO INTEIRO, SE FOR INVALIDO REGISTA O ERRO E REDIRECIONA PARA EQUIPMENT PHP
$equipmentId = filter_var($_POST['equipment_id'] ?? null, FILTER_VALIDATE_INT);
if ($equipmentId === false) {
    addMessage('error', 'Equipamento inválido.');
    redirect('/admin/equipment.php');
}

$db = getDatabaseConnection(); //LIGACAO BASE DE DADOS

try {
    // EXECUTA O DELETE REMOVENDO AS LIGACOES EM SESSION EQUIPMENT VIA ON DELETE CASCADE E REGISTA MENSAGEM DE SUCESSO OU ERRO
    // O ON DELETE CASCADE de Session_Equipment remove também as ligações
    // deste equipamento aos treinos pessoais onde foi usado.
    $stmt = $db->prepare('DELETE FROM Equipment WHERE equipment_id = ?');
    $stmt->execute([$equipmentId]);
    addMessage('success', 'Equipamento eliminado.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível eliminar o equipamento.');
}

redirect('/admin/equipment.php'); //REDIRECIONA