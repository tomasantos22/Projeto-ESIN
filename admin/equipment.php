<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_equipment.php e action_delete_equipment.php.
//ABRIR PHP EM DECLARE, IMPORTAR AUTH E CSRF, EXIGE PERFIL DE ADMINISTRADOR E ABRE A LIGACAO A BASE DE DADOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// Valores permitidos para a disponibilidade (iguais ao CHECK da tabela Equipment).
//DEFINE OS 3 ESTADOS VALIDOS DE DISPONIBILIDADE
const AVAILABILITIES = ['Available', 'In use', 'Maintenance'];

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional: /admin/equipment.php?availability=Maintenance
//LE VIABILITY VIA GET E SO MANTEM SE ESTIVER EM AVAILABILITIES 
//CASO CONTRARIO FICO NULL
// Só aceitamos um dos valores permitidos; qualquer outro fica null = sem filtro.
$filterAvailability = $_GET['availability'] ?? '';
if (!in_array($filterAvailability, AVAILABILITIES, true)) {
    $filterAvailability = null;
}

// Modo de edição: /admin/equipment.php?edit=3
//LE EDIT VIA GET
//SE FOR INTEIRO VALIDO, VAI BUSCAR ESSE EQUIPAMENTO A TABELA EQUIPMENT PARA PREENCHER FORMULARIO DE EDIÇAO SE NAO FICA NULL
$editEquipment = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT * FROM Equipment WHERE equipment_id = ?');
    $stmt->execute([$editId]);
    $editEquipment = $stmt->fetch() ?: null;
}

// Tipos já existentes (Cardio, Strength...) para sugerir no campo "Tipo".
//OBTEM O TIPO DE EQUIPAMENTOS JA EXISTENTES PARA SUGERIR CAMPO TIPO
//SEM DUPLICADOS POR CAUSA DO DISTINCT
$types = $db->query('SELECT DISTINCT type FROM Equipment ORDER BY type')->fetchAll();

// Lista de equipamentos, com o número de treinos pessoais em que cada um foi usado.
// "(? IS NULL OR ...)": se o filtro for NULL mostra todos.
// CONSULTA OS EUIPAMENTOS- ID NAME TYPE AVAILABIÇITY
//COM SUBQUERY CONTA EM QUANTAS LINHAS DE SESSIONS EQUIPMENTS CADA EQUIPAMENTO APARECE
//APLICA FILTRO OPCIONAL E ORDENA POR NOME
$stmt = $db->prepare(
    'SELECT q.equipment_id, q.name, q.type, q.availability,
            (SELECT COUNT(*) FROM Session_Equipment se WHERE se.equipment = q.equipment_id) AS uses
     FROM Equipment q
     WHERE (? IS NULL OR q.availability = ?)
     ORDER BY q.name'
);
$stmt->execute([$filterAvailability, $filterAvailability]); //EXECUTA QUERY COM 2 PARAMETROS DO FILTRO DE DISPONIBILIDADE
$equipmentList = $stmt->fetchAll(); //GUARDA O RESULTADO DA CONSULTA

// Cor do estado no Bootstrap.
//ASSOCIA CADA DISPONIBILIDADE A UMA COR
$availabilityColors = ['Available' => 'success', 'In use' => 'warning', 'Maintenance' => 'danger'];

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Equipamento';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1 class="h3 mb-4">Equipamento</h1> <!-- TITULO PRINCIPAL DA PAGINA -->

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $editEquipment ? 'Editar equipamento' : 'Novo equipamento' ?></h2> <!-- MUDA O TITULO DO CARTAO ENTRE EDITAR EQUIPAMENTO OU NOVO EQUIPAMENTO -->

        <form method="post" action="/admin/action_save_equipment.php"> <!-- ENVIO OS DADOS POR POST PARA O SCRIPT DE GRAVAÇAO -->
            <?php csrfField(); ?> <!-- CAMPO OCULTO VOM TOKEN CSRF -->
            <?php if ($editEquipment): ?>
                <?php /* Só existe ao editar: o script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
                <!-- QUANDO ESTA EM MODO EDIÇAO ENVIA O ID ESCONDIDO PARA QUE SAVE EQUIPMENT FACA UPDATE EM VEZ DE INSERT -->
                <input type="hidden" name="equipment_id" value="<?= (int) $editEquipment['equipment_id'] ?>">
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="name">Nome</label>  <!-- CAMPO DE TEXTO OBRIGATORIO PREENCHDIDO COM O NOME ATUAL SE ESTIVER A EDITAR -->
                    <input class="form-control" id="name" name="name" maxlength="100" required 
                           value="<?= e($editEquipment['name'] ?? '') ?>">
                </div>
                <div class="col-md-4"> <!-- INPUT DE TEXTO OBRIGATORIO LIGADO AO DATALIST QUE SUGERE OS TIPOS EXISTENTES EM TYPES -->
                    <label for="type">Tipo</label>
                    <?php /* list="..." liga o campo a uma <datalist>: sugere os tipos existentes, mas deixa escrever outro */ ?>
                    <input class="form-control" id="type" name="type" maxlength="50" required list="type-list"
                           value="<?= e($editEquipment['type'] ?? '') ?>">
                    <datalist id="type-list">
                        <?php foreach ($types as $t): ?>
                            <option value="<?= e($t['type']) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label for="availability">Disponibilidade</label> <!-- SELECT COM AS OPÇOES DE AVAILABILITIES ESCOLHENDO AVAILABLE POR DEFEITO AO CRIAR -->
                    <select class="form-control" id="availability" name="availability">
                        <?php foreach (AVAILABILITIES as $a): ?>
                            <option value="<?= e($a) ?>"
                                <?= ($editEquipment['availability'] ?? 'Available') === $a ? 'selected' : '' ?>>
                                <?= e($a) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- BOTAO DE SUBMETER, GUARADR AO EDITAR E ADICIONAR AO CRIAR, E CANCELAR NA EDIÇAO -->
            <button class="btn btn-primary" type="submit"><?= $editEquipment ? 'Guardar' : 'Adicionar' ?></button>
            <?php if ($editEquipment): ?>
                <a class="btn btn-secondary" href="/admin/equipment.php">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php /* Filtro: GET, porque só lê dados (não altera nada, por isso não precisa de token) */ ?>
<form method="get" class="row g-2 mb-3"> <!-- FORMULARIO DE FILTRO POR DISPONIBILIDADE COM BOTAO FILTRAR E LIMPAR QUANDO O FILTRO ESTA ATIVO -->
    <div class="col-auto">
        <select class="form-control" name="availability">
            <option value="">Toda a disponibilidade</option>
            <?php foreach (AVAILABILITIES as $a): ?>
                <option value="<?= e($a) ?>" <?= $filterAvailability === $a ? 'selected' : '' ?>>
                    <?= e($a) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" type="submit">Filtrar</button>
        <?php if ($filterAvailability !== null): ?>
            <a class="btn btn-secondary" href="/admin/equipment.php">Limpar</a>
        <?php endif; ?>
    </div>
</form>

<table class="table table-striped"> <!-- TABELA PARA EQUIPAMENTO COM O NOME TIPO BADGE COLORIDA COM DISPONIBILIDADE, NUMERO DE USOS O BOTAO DE EDITAR E FORMULARIO DE ELIMINAR -->
    <thead>
        <tr><th>Nome</th><th>Tipo</th><th>Disponibilidade</th><th>Usos em treinos</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($equipmentList as $item): ?>
        <tr>
            <td><?= e($item['name']) ?></td>
            <td><?= e($item['type']) ?></td>
            <td>
                <span class="badge bg-<?= $availabilityColors[$item['availability']] ?? 'secondary' ?>">
                    <?= e($item['availability']) ?>
                </span>
            </td>
            <td><?= (int) $item['uses'] ?></td>
            <td class="text-end">
                <a class="btn btn-sm btn-primary"
                   href="/admin/equipment.php?edit=<?= (int) $item['equipment_id'] ?>">Editar</a>
                <form method="post" action="/admin/action_delete_equipment.php" class="d-inline"
                      onsubmit="return confirm('Eliminar este equipamento também o remove dos treinos pessoais onde foi usado. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="equipment_id" value="<?= (int) $item['equipment_id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$equipmentList): ?>  <!-- SE O EQUIPMENT LIST TIVER VAZIO DA A MENSAGEM  QUE AINDA NAO HA EQUIPAMENTO -->
        <tr><td colspan="5" class="text-center text-muted">Ainda não há equipamento.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>