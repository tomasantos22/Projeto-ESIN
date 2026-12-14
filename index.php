<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Se o utilizador já estiver autenticado, encaminhá-lo para o dashboard correspondente
if (isLoggedIn()) {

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
        redirect('/login.php');
    }
}

// Configurações da página
$pageTitle = 'GRIND | Train Hard. Evolve.';
$mainClass = 'home-main';

require_once __DIR__ . '/templates/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">

    <div class="hero-content">

        <span class="hero-label">
            GRIND GYM
        </span>

        <h1>
            NÃO TREINES APENAS.<br>
            <span>EVOLUI.</span>
        </h1>

        <p>
            O teu espaço. O teu ritmo.
            A tua evolução começa aqui.
        </p>

        <div class="hero-buttons">

            <a href="/register.php" class="btn-primary">
                COMEÇA AGORA
            </a>

            <a href="#servicos" class="btn-outline">
                DESCOBRE MAIS
            </a>

        </div>

    </div>

    <div class="hero-number">
        <span>01</span>
        <p>YOUR JOURNEY<br>STARTS HERE</p>
    </div>

</section>


<!-- ABOUT SECTION -->
<section class="about-section" id="sobre">

    <div class="section-heading">
        <span>QUEM SOMOS</span>

        <h2>
            MAIS DO QUE UM GINÁSIO.<br>
            <span>UM ESTILO DE VIDA.</span>
        </h2>
    </div>

    <p class="about-text">
        No GRIND acreditamos que cada treino é uma oportunidade
        para superar limites e alcançar novos objetivos.

        Quer estejas a começar ou procures melhorar a tua
        performance, estamos aqui para acompanhar a tua evolução.
    </p>

</section>


<!-- SERVICES SECTION -->
<section class="services-section" id="servicos">

    <div class="section-heading">
        <span>O QUE OFERECEMOS</span>

        <h2>
            FOCA-TE NO TEU <span>PROGRESSO.</span>
        </h2>
    </div>

    <div class="services-grid">

        <article class="service-card">
            <span class="service-number">01</span>

            <h3>AULAS</h3>

            <p>
                Descobre as aulas disponíveis e encontra
                sessões adequadas aos teus objetivos.
            </p>
        </article>


        <article class="service-card">
            <span class="service-number">02</span>

            <h3>TREINO PERSONALIZADO</h3>

            <p>
                Marca sessões individuais e trabalha
                com acompanhamento de um treinador.
            </p>
        </article>


        <article class="service-card">
            <span class="service-number">03</span>

            <h3>NUTRIÇÃO</h3>

            <p>
                Acede a consultas de nutrição e recebe
                acompanhamento para os teus objetivos.
            </p>
        </article>

    </div>

</section>


<!-- CALL TO ACTION -->
<section class="cta-section">

    <span>ESTÁS PRONTO?</span>

    <h2>
        O TEU PRÓXIMO NÍVEL<br>
        <span>COMEÇA AGORA.</span>
    </h2>

    <a href="/register.php" class="btn-primary">
        JUNTA-TE AO GRIND
    </a>

</section>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
