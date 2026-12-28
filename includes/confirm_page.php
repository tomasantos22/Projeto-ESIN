<?php
declare(strict_types=1);

//  mostramos
// uma página normal com a pergunta e dois botões: "Sim" (um formulário POST com token CSRF,
// que chama o script de ação) e "Voltar" (um link). Quem chama esta função tem de ter
// incluído o csrf.php (para o csrfField) e o utils.php (para o e()).
//
// $question  : a pergunta ("Eliminar a aula «Yoga»?")
// $warning   : aviso sobre as consequências (pode ser vazio)
// $actionUrl : o script de ação que faz a alteração (recebe o POST)
// $fields    : campos escondidos a enviar ao script de ação (nome => valor)
// $button    : texto do botão de confirmação
// $backUrl   : para onde volta quem desistir
function renderConfirmation(
    string $question,
    string $warning,
    string $actionUrl,
    array $fields,
    string $button,
    string $backUrl
): void {
    ?>
    <h1>Confirmar</h1>

    <section class="admin-card">
        <h2><?= e($question) ?></h2>

        <?php if ($warning !== ''): ?>
            <p class="admin-warning"><?= e($warning) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= e($actionUrl) ?>" class="admin-inline">
            <?php csrfField(); ?>
            <?php foreach ($fields as $name => $value): ?>
                <input type="hidden" name="<?= e((string) $name) ?>" value="<?= e((string) $value) ?>">
            <?php endforeach; ?>
            <button class="admin-button admin-button-danger" type="submit"><?= e($button) ?></button>
        </form>
        <a class="admin-button admin-button-secondary" href="<?= e($backUrl) ?>">Voltar</a>
    </section>
    <?php
}