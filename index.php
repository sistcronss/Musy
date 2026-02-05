<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

// Destaques: usuários com plano ativo Destaque/Premium
$sqlFeatured = "
        SELECT u.id, p.artistic_name, p.city, p.state, p.musical_style, p.instrument, p.level, p.photo_path,
                     pl.slug AS plan_slug
        FROM subscriptions s
        JOIN plans pl ON pl.id = s.plan_id
        JOIN users u ON u.id = s.user_id
        JOIN profiles p ON p.user_id = u.id
        WHERE s.status = 'active'
            AND (s.ends_at IS NULL OR s.ends_at > NOW())
            AND pl.slug IN ('destaque','premium')
            AND u.is_active = 1
        ORDER BY s.id DESC
        LIMIT 6
";
$featured = db()->query($sqlFeatured)->fetchAll();

// Últimas postagens
$sqlPosts = "
        SELECT post.id, post.category, post.title, post.body, post.created_at,
                     u.id AS user_id, pr.artistic_name, pr.city, pr.state
        FROM posts post
        JOIN users u ON u.id = post.user_id
        JOIN profiles pr ON pr.user_id = u.id
        WHERE post.is_hidden = 0
        ORDER BY post.created_at DESC
        LIMIT 6
";
$latestPosts = db()->query($sqlPosts)->fetchAll();

render_header('Início');
?>

<section class="hero hero--simple hero--slider" data-hero-slider data-images="/assets/images/hero/instrument-1.svg|/assets/images/hero/instrument-2.svg|/assets/images/hero/instrument-3.svg">
    <div class="hero-content">
        <h1>Conectando músicos e bandas do Brasil</h1>
        <p>
            Encontre músicos, forme sua banda, divulgue seu trabalho e faça parte de uma comunidade musical independente.
        </p>

        <div class="hero-buttons">
            <a href="/register.php" class="btn btn-primary">Criar conta</a>
            <a href="/community.php" class="btn btn-secondary">Explorar comunidade</a>
        </div>
    </div>
</section>

<section class="how-it-works">
    <h2>Como funciona?</h2>

    <div class="steps">
        <div class="step">
            <h3>Crie seu perfil</h3>
            <p>Cadastre-se como músico ou banda, informe seu estilo, instrumento e cidade.</p>
        </div>
        <div class="step">
            <h3>Conecte-se</h3>
            <p>Use a busca e as mensagens para encontrar gente pro seu projeto.</p>
        </div>
        <div class="step">
            <h3>Divulgue seu som</h3>
            <p>Ative um plano quando quiser e ganhe mais visibilidade na plataforma.</p>
        </div>
    </div>
</section>

<section class="highlights">
    <div class="section__head">
        <h2>Músicos e bandas em destaque</h2>
        <a class="btn btn-secondary" href="/search.php">Buscar perfis</a>
    </div>

    <?php if (!$featured): ?>
        <p class="sub" style="margin:12px 0 0">Ainda não há perfis em destaque. Seja o primeiro!</p>
    <?php else: ?>
        <div class="cards">
            <?php foreach ($featured as $f): ?>
                <div class="card card--mini">
                    <img src="<?= e((string)($f['photo_path'] ?: '/assets/images/default-avatar.svg')) ?>" alt="Foto" onerror="this.src='/assets/images/default-avatar.svg'">
                    <h3><?= e((string)$f['artistic_name']) ?></h3>
                    <p><?= e((string)$f['musical_style']) ?> • <?= e((string)$f['city']) ?> - <?= e((string)$f['state']) ?></p>
                    <a href="/profile.php?id=<?= (int)$f['id'] ?>" class="btn-small">Ver perfil</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="cta">
    <h2>Pronto para fazer parte da cena musical?</h2>
    <p>Crie sua conta gratuitamente e comece agora mesmo.</p>
    <a href="/register.php" class="btn btn-primary">Cadastrar agora</a>
</section>

<section class="section card">
    <div class="section__head">
        <div>
            <h2 class="card__title" style="margin:0">Últimas postagens</h2>
            <p class="sub" style="margin:6px 0 0">Pedidos de integrantes, bandas em formação e músicos disponíveis.</p>
        </div>
        <a class="btn btn-secondary" href="/community.php">Ver feed completo</a>
    </div>

    <div class="list" style="margin-top:14px">
        <?php if (!$latestPosts): ?>
            <div class="alert">Ainda não há postagens. Seja o(a) primeiro(a)!</div>
        <?php else: ?>
            <?php foreach ($latestPosts as $p): ?>
                <div class="card post" style="padding:14px">
                    <div class="post__meta">
                        <span class="badge badge--muted"><?= e((string)$p['category']) ?></span>
                        <span><?= e((string)$p['artistic_name']) ?> (<?= e((string)$p['city']) ?>/<?= e((string)$p['state']) ?>)</span>
                        <span>•</span>
                        <span><?= e(date('d/m/Y H:i', strtotime((string)$p['created_at']))) ?></span>
                    </div>
                    <h3 class="post__title"><?= e((string)$p['title']) ?></h3>
                    <p class="post__body"><?= e((string)$p['body']) ?></p>
                    <div class="post__actions">
                        <a class="btn btn-secondary" href="/profile.php?id=<?= (int)$p['user_id'] ?>">Ver perfil</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php render_footer();
