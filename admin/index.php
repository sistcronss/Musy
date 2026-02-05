<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/header.php';

require_admin();

$pdo = db();

$usersTotal = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$usersActive = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
$postsTotal = (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$postsHidden = (int)$pdo->query('SELECT COUNT(*) FROM posts WHERE is_hidden = 1')->fetchColumn();
$subsActive = (int)$pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND (ends_at IS NULL OR ends_at > NOW())")->fetchColumn();

$recentUsers = $pdo->query("SELECT u.id, u.email, u.created_at, p.artistic_name, p.city, p.state
                            FROM users u JOIN profiles p ON p.user_id=u.id
                            ORDER BY u.created_at DESC LIMIT 8")->fetchAll();

$recentPosts = $pdo->query("SELECT post.id, post.title, post.category, post.created_at, post.is_hidden,
                            pr.artistic_name, pr.city, pr.state
                            FROM posts post
                            JOIN profiles pr ON pr.user_id = post.user_id
                            ORDER BY post.created_at DESC LIMIT 8")->fetchAll();

render_header('Admin');
?>

<h1 class="h1">Painel administrativo</h1>
<p class="sub">Gerencie usuários, planos e moderação do feed.</p>

<section class="grid grid--3">
  <div class="card kpi"><div><div class="lbl">Usuários (ativos)</div><div class="num"><?= $usersActive ?></div></div><div class="sub">Total: <?= $usersTotal ?></div></div>
  <div class="card kpi"><div><div class="lbl">Assinaturas ativas</div><div class="num"><?= $subsActive ?></div></div><div class="sub">Destaque/Premium</div></div>
  <div class="card kpi"><div><div class="lbl">Postagens (ocultas)</div><div class="num"><?= $postsHidden ?></div></div><div class="sub">Total: <?= $postsTotal ?></div></div>
</section>

<section style="margin-top:16px" class="grid grid--2">
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
      <h2 class="card__title" style="margin:0">Atalhos</h2>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn--ghost" href="/admin/users.php">Usuários</a>
        <a class="btn btn--ghost" href="/admin/posts.php">Postagens</a>
        <a class="btn btn--ghost" href="/admin/plans.php">Planos</a>
      </div>
    </div>
    <p class="sub" style="margin-top:10px">Dica: para criar o primeiro admin, atualize o campo <strong>role</strong> do seu usuário para <strong>admin</strong> no MySQL.</p>
  </div>

  <div class="card">
    <h2 class="card__title">Boas práticas</h2>
    <div class="list">
      <div class="sub">• Modere conteúdo ofensivo/fora do tema ocultando postagens.</div>
      <div class="sub">• Desative usuários que violarem regras.</div>
      <div class="sub">• Revise preços/planos antes da integração de pagamento.</div>
    </div>
  </div>
</section>

<section style="margin-top:16px" class="grid grid--2">
  <div class="card">
    <h2 class="card__title">Cadastros recentes</h2>
    <table class="table">
      <thead>
        <tr><th>ID</th><th>Artista</th><th>Cidade</th><th>Criado</th></tr>
      </thead>
      <tbody>
      <?php foreach ($recentUsers as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= e((string)$u['artistic_name']) ?><div class="sub"><?= e((string)$u['email']) ?></div></td>
          <td><?= e((string)$u['city']) ?>/<?= e((string)$u['state']) ?></td>
          <td><?= e(date('d/m H:i', strtotime((string)$u['created_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2 class="card__title">Postagens recentes</h2>
    <table class="table">
      <thead>
        <tr><th>Categoria</th><th>Título</th><th>Autor</th><th>Status</th></tr>
      </thead>
      <tbody>
      <?php foreach ($recentPosts as $p): ?>
        <tr>
          <td><?= e((string)$p['category']) ?></td>
          <td><?= e((string)$p['title']) ?><div class="sub"><?= e(date('d/m H:i', strtotime((string)$p['created_at']))) ?></div></td>
          <td><?= e((string)$p['artistic_name']) ?><div class="sub"><?= e((string)$p['city']) ?>/<?= e((string)$p['state']) ?></div></td>
          <td><?= (int)$p['is_hidden'] ? 'Oculta' : 'Visível' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_footer();
