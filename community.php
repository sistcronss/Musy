<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

require_login();

$meId = current_user_id();

// Criar postagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'create_post') {
    require_csrf();

    $category = (string)($_POST['category'] ?? 'geral');
    $title = trim((string)($_POST['title'] ?? ''));
    $body = trim((string)($_POST['body'] ?? ''));

    if (!in_array($category, ['procuro','formando','disponivel','geral'], true)) {
        flash_set('error', 'Categoria inválida.');
        header('Location: /community.php');
        exit;
    }
    if ($title === '' || $body === '') {
        flash_set('error', 'Título e conteúdo são obrigatórios.');
        header('Location: /community.php');
        exit;
    }

    $stmt = db()->prepare('INSERT INTO posts (user_id, category, title, body) VALUES (?, ?, ?, ?)');
    $stmt->execute([$meId, $category, $title, $body]);

    flash_set('success', 'Postagem publicada!');
    header('Location: /community.php');
    exit;
}

// Curtir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'like') {
    require_csrf();
    $postId = (int)($_POST['post_id'] ?? 0);
    if ($postId > 0) {
        try {
            $stmt = db()->prepare('INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)');
            $stmt->execute([$postId, $meId]);
        } catch (Throwable $e) {
            // Já curtiu: ignore
        }
    }
    header('Location: /community.php');
    exit;
}

// Comentar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'comment') {
    require_csrf();
    $postId = (int)($_POST['post_id'] ?? 0);
    $body = trim((string)($_POST['body'] ?? ''));
    if ($postId > 0 && $body !== '') {
        $stmt = db()->prepare('INSERT INTO post_comments (post_id, user_id, body) VALUES (?, ?, ?)');
        $stmt->execute([$postId, $meId, $body]);
        flash_set('success', 'Comentário enviado.');
    }
    header('Location: /community.php');
    exit;
}

$sql = "
  SELECT post.*, pr.artistic_name, pr.city, pr.state,
         (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = post.id) AS likes
  FROM posts post
  JOIN profiles pr ON pr.user_id = post.user_id
  JOIN users u ON u.id = post.user_id
  WHERE post.is_hidden = 0 AND u.is_active = 1
  ORDER BY post.created_at DESC
  LIMIT 50
";
$posts = db()->query($sql)->fetchAll();

// Comentários por post
$commentsByPost = [];
if ($posts) {
    $ids = array_map(fn($p) => (int)$p['id'], $posts);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $csql = "
      SELECT c.*, pr.artistic_name
      FROM post_comments c
      JOIN profiles pr ON pr.user_id = c.user_id
      WHERE c.is_hidden = 0 AND c.post_id IN ($in)
      ORDER BY c.created_at ASC
    ";
    $stmt = db()->prepare($csql);
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $c) {
        $commentsByPost[(int)$c['post_id']][] = $c;
    }
}

render_header('Comunidade');
?>

<h1 class="h1">Comunidade</h1>
<p class="sub">Publique oportunidades: “Procuro vocalista”, “Banda em formação”, “Músico disponível”.</p>

<section class="card">
  <h2 class="card__title">Nova postagem</h2>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create_post">

    <div class="row">
      <div style="flex:1">
        <label class="label">Categoria</label>
        <select class="input" name="category">
          <option value="procuro">Procuro integrante</option>
          <option value="formando">Banda em formação</option>
          <option value="disponivel">Músico disponível</option>
          <option value="geral">Geral</option>
        </select>
      </div>
      <div style="flex:2">
        <label class="label">Título</label>
        <input class="input" name="title" required placeholder="Ex: Procuro baixista para banda de rock">
      </div>
    </div>

    <label class="label">Conteúdo</label>
    <textarea class="input" name="body" required placeholder="Descreva a vaga, referências, ensaios, etc..."></textarea>

    <div style="margin-top:12px">
      <button class="btn btn-primary" type="submit">Publicar</button>
    </div>
  </form>
</section>

<section style="margin-top:16px" class="card">
  <h2 class="card__title">Feed</h2>

  <div class="list">
    <?php if (!$posts): ?>
      <div class="alert">Ainda não há postagens.</div>
    <?php endif; ?>

    <?php foreach ($posts as $p): ?>
      <article class="card post" style="padding:14px">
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
          <form method="post" style="margin:0">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="like">
            <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
            <button class="btn btn-secondary" type="submit">Curtir (<?= (int)$p['likes'] ?>)</button>
          </form>
        </div>

        <div class="card" style="padding:12px">
          <div class="card__title">Comentários</div>
          <?php $cs = $commentsByPost[(int)$p['id']] ?? []; ?>
          <?php if (!$cs): ?>
            <div class="sub">Seja o primeiro a comentar.</div>
          <?php else: ?>
            <div class="list" style="gap:8px">
              <?php foreach ($cs as $c): ?>
                <div class="card" style="padding:10px">
                  <div class="sub" style="display:flex;justify-content:space-between;gap:10px">
                    <span><?= e((string)$c['artistic_name']) ?></span>
                    <span><?= e(date('d/m H:i', strtotime((string)$c['created_at']))) ?></span>
                  </div>
                  <div style="margin-top:6px;white-space:pre-wrap"><?= e((string)$c['body']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" style="margin-top:10px">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="comment">
            <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
            <textarea class="input" name="body" placeholder="Comente..."></textarea>
            <div style="margin-top:10px">
              <button class="btn btn-primary" type="submit">Enviar comentário</button>
            </div>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php render_footer();
