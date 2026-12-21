<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_equipment.php e action_delete_equipment.php.
//ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS DE CSRF, EXIGE ADMINISTRADOR E ABRE LIGACAO A BASE DE DADOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// Valores permitidos para a disponibilidade (iguais ao CHECK da tabela Equipment).
const AVAILABILITIES = ['Available', 'In use', 'Maintenance'];

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional: /admin/equipment.php?availability=Maintenance
// Só aceitamos um dos valores permitidos; qualquer outro fica null = sem filtro.
//LISTA FIXA DOS VALORES VALIDOS DE DISPONIBILIDADE
$filterAvailability = $_GET['availability'] ?? '';
if (!in_array($filterAvailability, AVAILABILITIES, true)) {
    $filterAvailability = null;
}

// Modo de edição: /admin/equipment.php?edit=3
//LE A VIABILITY VIA GET E SO MANTEM SE TIVER EM AVAILABILITIES, CASO CONTRARIO FICA NULL
$editEquipment = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT); //LE E VALIDA O ID
if ($editId !== false && $editId !== null) { //POR DEFEITO NAO ESTAMOS A EDITAR NENHUM EQUIPAMENTO
    $stmt = $db->prepare('SELECT * FROM Equipment WHERE equipment_id = ?'); //PREPARA O SELECT PARAMETRIZADO
    $stmt->execute([$editId]); //EXECUTA COM O ID
    $editEquipment = $stmt->fetch() ?: null; //GUARDA O REGISTO OU NULL SE NAO EXISTIR
}

// Tipos já existentes (Cardio, Strength...) para sugerir no campo "Tipo".
//VAI BUSCAR OS TIPOS JA EXISTENTES SEM DUPLICADOS (DISTINCT) PARA SUGERIR NO CAMPO
$types = $db->query('SELECT DISTINCT type FROM Equipment ORDER BY type')->fetchAll();

// Lista de equipamentos, com o número de treinos pessoais em que cada um foi usado.
// "(? IS NULL OR ...)": se o filtro for NULL mostra todos.
$stmt = $db->prepare( //PREPARA A QUERY PRINCIPAL DA LISTAGEM; SUBQUERY QUE CONTA QUANTOS REGISTOS DE SESSION EQUIPMENT ESTE EQUIPAMENTO APARECE. VAI A TABELA EQUIPMENT. APLICA O FILTRO OPCIONAL E ORDENA ALFABETICAMENTE POR NOME
    'SELECT q.equipment_id, q.name, q.type, q.availability, 
            (SELECT COUNT(*) FROM Session_Equipment se WHERE se.equipment = q.equipment_id) AS uses
     FROM Equipment q
     WHERE (? IS NULL OR q.availability = ?)
     ORDER BY q.name'
);
$stmt->execute([$filterAvailability, $filterAvailability]); //PASSA O FILTRA 2 VEZES (UMA PARA CADA ?)
// O 1 FILTRO VE SE NAO HA FILTROS ATIVOS; O 2 FILTRO É CASO HAJA FILTROS ATIVOS COMPARA A COLUNA VIABILITY COM A DE EQUIPMENTS E COM ESSE VALOR ESCOLHIDO
$equipmentList = $stmt->fetchAll(); //GUARDA OS EQUIPAMENTOS DEVOLVIDOS

// Classe CSS de cada estado (cores definidas no admin.css).
//MAPEIA CADA ESTADO PARA A CLASSE CSS DE COR CORRESPONDENTE
$availabilityBadges = ['Available' => 'badge-ok', 'In use' => 'badge-warn', 'Maintenance' => 'badge-bad'];

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Equipamento'; //TITULO DA PAGINA
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Equipamento</h1> <!-- TITULO PRINCIPAL -->
<p class="admin-note">Gere o equipamento do ginásio e a sua disponibilidade.</p> <!-- NOTA EXPLICATIVA -->

<section class="admin-card"> <!-- CARTAO DO FORMULARIO -->
    <h2><?= $editEquipment ? 'Editar equipamento' : 'Novo equipamento' ?></h2> <!-- TITULO CONFORME O MODO-->

    <form method="post" action="/admin/action_save_equipment.php"> <!-- ENVIA POR POST O SCRIPT PARA SAVE -->
        <?php csrfField(); ?> <!-- TOKEN CSRF -->
        <?php if ($editEquipment): ?> <!-- SO SE SE ESTIVER A EDITAR, ENVIA O EQUIPMENT ID ESCONDIDO PARA O SCRIPT DECVIDIR ENTRE UPDATE E INSERT -->
            <?php /* Só existe ao editar: o script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
            <input type="hidden" name="equipment_id" value="<?= (int) $editEquipment['equipment_id'] ?>">
        <?php endif; ?>

        <div class="admin-fields"> <!-- CAMPOS -->
            <div class="admin-field">
                <label for="name">Nome</label> <!-- CAMPO DO NOME OBRIGATORIO COM NO MAXIMO 100 CARACTERES -->
                <input id="name" name="name" maxlength="100" required value="<?= e($editEquipment['name'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="type">Tipo</label> <!-- CAMPO TIPO -->
                <?php /* list="..." liga o campo a uma <datalist>: sugere os tipos existentes, mas deixa escrever outro */ ?>
                <input id="type" name="type" maxlength="50" required list="type-list"
                       value="<?= e($editEquipment['type'] ?? '') ?>">
                <datalist id="type-list"> <!-- LISTA DE SUGESTOES -->
                    <?php foreach ($types as $t): ?> <!-- PREECHE AS SUGESTOES COM OS VALORES DE TYPES -->
                        <option value="<?= e($t['type']) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="admin-field">
                <label for="availability">Disponibilidade</label> <!-- DROPDOWN DE DISPONIBILIDADE -->
                <select id="availability" name="availability">
                    <?php foreach (AVAILABILITIES as $a): ?> <!-- PERCORRE OS ESTADOS VALIDOS -->
                        <option value="<?= e($a) ?>" 
                            <?= ($editEquipment['availability'] ?? 'Available') === $a ? 'selected' : '' ?>> <!-- MARCA SELECTED NO ESTADO ATUAL, OU AVAILABLE POR DEFEITO -->
                            <?= e($a) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button class="admin-button" type="submit"><?= $editEquipment ? 'Guardar' : 'Adicionar' ?></button> <!-- BOTAO DE SUBMISSAO -->
        <?php if ($editEquipment): ?>
            <a class="admin-button admin-button-secondary" href="/admin/equipment.php">Cancelar</a> <!-- SE SE ESTIVER A EDITAR APARECE O BOTAO DE CANCELAR -->
        <?php endif; ?>
    </form>
</section>

<!-- FORMULARIO GET DE FILTRAGEM, SEM CSRF PORQUE SO LE -->
<form method="get" class="admin-filters">
    <select name="availability"> <!-- DROPDOWN DO FILTRO MANTENDO O SELECTED EM FILTERAVAILABILITY -->
        <option value="">Toda a disponibilidade</option>
        <?php foreach (AVAILABILITIES as $a): ?>
            <option value="<?= e($a) ?>" <?= $filterAvailability === $a ? 'selected' : '' ?>><?= e($a) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTAO DE FILTRAR QUE APLICA O FILTRO -->
    <?php if ($filterAvailability !== null): ?>
        <a class="admin-button admin-button-secondary" href="/admin/equipment.php">Limpar</a> <!-- QUANDO HA UM FILTRO ATIVO MOSTRA O BOTAO LIMPAR -->
    <?php endif; ?>
</form>

<!-- TABELA -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Nome</th><th>Tipo</th><th>Disponibilidade</th><th>Usos em treinos</th><th></th> <!-- 5 COLUNAS -->
        </tr>
        <?php foreach ($equipmentList as $item): ?> <!-- CICLO POR EQUIPAMENTO -->
            <tr>
                <td><?= e($item['name']) ?></td> <!-- NOME DO EQUIPAMENTO -->
                <td><?= e($item['type']) ?></td> <!-- TIPO -->
                <td>
                    <span class="admin-badge <?= $availabilityBadges[$item['availability']] ?? 'badge-muted' ?>"> <!-- BADGE DE DISPONIBILIDADE COM COR -->
                        <?= e($item['availability']) ?>
                    </span>
                </td>
                <td><?= (int) $item['uses'] ?></td> <!-- NUMERO DE USOS VINDOS DA SUBQUERY -->
                <td class="admin-actions"> <!-- COLUNA DE AÇOES --> 
                    <a class="admin-button admin-button-small" 
                       href="/admin/equipment.php?edit=<?= (int) $item['equipment_id'] ?>">Editar</a> <!-- BOTAO EDITAR, ENTRA EM MODO EDICAO E CRIA FORMULARIO POST PARA ELIMINAR COM CONFIRMACAO -->
                    <form method="post" action="/admin/action_delete_equipment.php" class="admin-inline"
                          onsubmit="return confirm('Eliminar este equipamento também o remove dos treinos pessoais onde foi usado. Continuar?');">
                        <?php csrfField(); ?> <!-- TOKEN CSRF -->
                        <input type="hidden" name="equipment_id" value="<?= (int) $item['equipment_id'] ?>">
                        <button class="admin-button admin-button-small admin-button-danger" type="submit">Eliminar</button> <!-- BOTAO VERMELHO ELIMINAR -->
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$equipmentList): ?> <!-- SE ESTIVER O ESTADO VAZIO VAI METER A MENSAGEM NAS 5 COLUNAS -->
            <tr><td colspan="5" class="admin-empty">Ainda não há equipamento.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>