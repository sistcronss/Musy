<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/header.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = (string)($_POST['action'] ?? '');
    $postId = (int)($_POST['post_id'] ?? 0);

    if ($postId > 0) {
        if ($action === 'hide') {
            $reason = trim((string)($_POST['reason'] ?? ''));
            $stmt = db()->prepare('UPDATE posts SET is_hidden = 1, hidden_reason = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$reason ?: 'Ocultado pela moderação', $postId]);
            flash_set('success', 'Postagem ocultada.');
        }
        if ($action === 'unhide') {
            $stmt = db()->prepare('UPDATE posts SET is_hidden = 0, hidden_reason = NULL, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$postId]);
            flash_set('success', 'Postagem reativada.');
        }
        if ($action === 'delete') {
            $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
            $stmt->execute([$postId]);
            flash_set('success', 'Postagem removida.');
        }
    }

    header('Location: /admin/posts.php');
    exit;
}

$sql = "
  SELECT post.*, pr.artistic_name, pr.city, pr.state
  FROM posts post
  JOIN profiles pr ON pr.user_id = post.user_id
  ORDER BY post.created_at DESC
  LIMIT 200
";
$posts = db()->query($sql)->fetchAll();

render_header('Admin - Postagens');
?>

<h1 class="h1">Postagens</h1>
<p class="sub">Modere o feed (ocultar, reativar ou remover).</p>

<section class="card">
  <table class="table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Categoria</th>
        <th>Título</th>
        <th>Autor</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($posts as $p): ?>
        <tr>
          <td><?= (int)$p['id'] ?></td>
          <td><?= e((string)$p['category']) ?></td>
          <td>
            <?= e((string)$p['title']) ?>
            <div class="sub"><?= e(date('d/m/Y H:i', strtotime((string)$p['created_at']))) ?></div>
            <div class="sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:480px"><?= e((string)$p['body']) ?></div>
          </td>
          <td><?= e((string)$p['artistic_name']) ?><div class="sub"><?= e((string)$p['city']) ?>/<?= e((string)$p['state']) ?></div></td>
          <td><?= (int)$p['is_hidden'] ? 'Oculta' : 'Visível' ?></td>
          <td>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <?php if (!(int)$p['is_hidden']): ?>
                <form method="post" style="margin:0;display:flex;gap:8px;flex-wrap:wrap">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="hide">
                  <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
                  <input class="input" name="reason" placeholder="Motivo (opcional)" style="max-width:200px">
                  <button class="btn btn--ghost" type="submit">Ocultar</button>
                </form>
              <?php else: ?>
                <form method="post" style="margin:0">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="unhide">
                  <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
                  <button class="btn btn--ghost" type="submit">Reativar</button>
                </form>
              <?php endif; ?>

              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn--danger" type="submit" onclick="return confirm('Remover esta postagem?')">Remover</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_footer();
