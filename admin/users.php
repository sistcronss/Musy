<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/header.php';

require_admin();

// Ações: ativar/desativar, tornar admin/user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = (string)($_POST['action'] ?? '');
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        if ($action === 'toggle_active') {
            $stmt = db()->prepare('UPDATE users SET is_active = IF(is_active=1,0,1) WHERE id = ?');
            $stmt->execute([$userId]);
            flash_set('success', 'Status do usuário atualizado.');
        }
        if ($action === 'set_role') {
            $role = (string)($_POST['role'] ?? 'user');
            if (!in_array($role, ['user','admin'], true)) {
                flash_set('error', 'Role inválida.');
            } else {
                $stmt = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
                $stmt->execute([$role, $userId]);
                flash_set('success', 'Permissão atualizada.');
            }
        }
    }

    header('Location: /admin/users.php');
    exit;
}

$sql = "
  SELECT u.id, u.email, u.role, u.is_active, u.created_at,
         p.artistic_name, p.city, p.state,
         (
            SELECT pl.slug
            FROM subscriptions s
            JOIN plans pl ON pl.id = s.plan_id
            WHERE s.user_id = u.id AND s.status='active' AND (s.ends_at IS NULL OR s.ends_at > NOW())
            ORDER BY s.id DESC
            LIMIT 1
         ) AS plan_slug
  FROM users u
  JOIN profiles p ON p.user_id = u.id
  ORDER BY u.created_at DESC
  LIMIT 200
";
$users = db()->query($sql)->fetchAll();

render_header('Admin - Usuários');
?>

<h1 class="h1">Usuários</h1>
<p class="sub">Ative/desative contas e defina permissões de admin.</p>

<section class="card">
  <table class="table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Artista</th>
        <th>Cidade</th>
        <th>Plano</th>
        <th>Role</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td>
            <a href="/profile.php?id=<?= (int)$u['id'] ?>"><?= e((string)$u['artistic_name']) ?></a>
            <div class="sub"><?= e((string)$u['email']) ?></div>
          </td>
          <td><?= e((string)$u['city']) ?>/<?= e((string)$u['state']) ?></td>
          <td><?= e((string)($u['plan_slug'] ?: '—')) ?></td>
          <td><?= e((string)$u['role']) ?></td>
          <td><?= (int)$u['is_active'] ? 'Ativo' : 'Desativado' ?></td>
          <td>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_active">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn--ghost" type="submit"><?= (int)$u['is_active'] ? 'Desativar' : 'Ativar' ?></button>
              </form>

              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="set_role">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                <button class="btn btn--ghost" type="submit"><?= $u['role'] === 'admin' ? 'Tornar user' : 'Tornar admin' ?></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_footer();
