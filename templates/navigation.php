<header class="site-header">

    <nav class="navbar">

        <a href="/index.php" class="brand">
            <img src="/images/logo.png" alt="GRIND">
        </a>

        <div class="nav-links">
            <a href="/index.php">Início</a>
            <a href="/index.php#servicos">Serviços</a>
            <a href="/index.php#sobre">Sobre nós</a>
        </div>

        <div class="nav-actions">

            <?php if (isLoggedIn()): ?>

                <?php if (currentUserHasRole('admin')): ?>
                    <a href="/admin/dashboard.php" class="btn-outline">
                        Dashboard
                    </a>

                <?php elseif (currentUserHasRole('trainer')): ?>
                    <a href="/trainer/dashboard.php" class="btn-outline">
                        Dashboard
                    </a>

                <?php elseif (currentUserHasRole('nutritionist')): ?>
                    <a href="/nutritionist/dashboard.php" class="btn-outline">
                        Dashboard
                    </a>

                <?php elseif (currentUserHasRole('member')): ?>
                    <a href="/member/dashboard.php" class="btn-outline">
                        Dashboard
                    </a>
                <?php endif; ?>

                <form method="POST" action="/logout.php">
                    <?php csrfField(); ?>
                    <button type="submit" class="btn-primary">
                        Sair
                    </button>
                </form>

            <?php else: ?>

                <a href="/login.php" class="btn-outline">
                    Entrar
                </a>

                <a href="/register.php" class="btn-primary">
                    Criar conta
                </a>

            <?php endif; ?>

        </div>

    </nav>

</header>
