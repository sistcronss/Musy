<?php
// Header + Footer HTML (layout simples e responsivo)

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function render_header(string $title): void
{
    $user = current_user();
    $flash = flash_get();

    ?><!doctype html>
    <html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - Musy</title>
        <link rel="stylesheet" href="/assets/css/style.css">
        <script defer src="/assets/js/app.js"></script>
    </head>
    <body>
        <header class="topbar">
            <div class="container topbar__inner">
                <a class="brand" href="/index.php" aria-label="Musy - página inicial">
                    <span class="brand__logoWrap" aria-hidden="true">
                        <img class="brand__logo" src="/assets/images/Logo.png" alt="" loading="eager" decoding="async" onerror="if(!this.dataset.fallback){this.dataset.fallback='1';this.src='/assets/images/uploads/Logo.png';}else{this.style.display='none';}">
                    </span>
                </a>
                <button class="nav-toggle" type="button" data-nav-toggle aria-label="Abrir menu" aria-expanded="false">Menu</button>
                <nav class="nav" data-nav>
                    <a class="nav__link" href="/community.php">Comunidade</a>
                    <a class="nav__link" href="/search.php">Buscar</a>
                    <a class="nav__link" href="/plans.php">Planos</a>
                    <?php if ($user): ?>
                        <a class="nav__link" href="/profile.php">Meu perfil</a>
                        <a class="nav__link" href="/profile.php?tab=messages">Mensagens</a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a class="nav__link" href="/admin/index.php">Admin</a>
                        <?php endif; ?>
                        <form class="nav__logout" method="post" action="/login.php">
                            <input type="hidden" name="action" value="logout">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <button class="btn btn--ghost" type="submit">Sair</button>
                        </form>
                    <?php else: ?>
                        <div class="nav__actions">
                            <a class="btn btn--ghost" href="/login.php">Entrar</a>
                            <a class="btn" href="/register.php">Criar conta</a>
                        </div>
                    <?php endif; ?>
                </nav>
            </div>
        </header>

        <main class="container page">
            <?php if ($flash): ?>
                <div class="alert alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
        </main>
        <footer class="footer">
            <div class="container footer__inner">
                <div>© <?= date('Y') ?> Musy — comunidade musical do Brasil.</div>
                <div class="footer__links">
                    <a href="/plans.php">Planos</a>
                    <a href="/community.php">Comunidade</a>
                </div>
            </div>
        </footer>
    </body>
    </html>
    <?php
}
