<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'logout') {
    require_csrf();
    logout_user();
    flash_set('success', 'Você saiu da sua conta.');
    header('Location: /login.php');
    exit;
}

if (is_logged_in()) {
    header('Location: /index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['action'])) {
    require_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !(int)$user['is_active'] || !password_verify($password, (string)$user['password_hash'])) {
        $error = 'E-mail ou senha inválidos.';
    } else {
        login_user((int)$user['id']);
        flash_set('success', 'Bem-vindo(a) de volta!');
        header('Location: /index.php');
        exit;
    }
}

render_header('Entrar');
?>

<h1 class="h1">Entrar</h1>
<p class="sub">Acesse sua conta para divulgar e se conectar.</p>

<div class="grid grid--2">
  <div class="card">
    <h2 class="card__title">Login</h2>
    <?php if ($error): ?>
      <div class="alert alert--error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <label class="label">E-mail</label>
      <input class="input" type="email" name="email" required value="<?= e((string)($_POST['email'] ?? '')) ?>">

      <label class="label">Senha</label>
      <input class="input" type="password" name="password" required>

      <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn btn-primary" type="submit">Entrar</button>
        <a class="btn btn-secondary" href="/register.php">Criar conta</a>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 class="card__title">Por que entrar?</h2>
    <div class="list">
      <div class="card" style="padding:12px">
        <div class="kpi"><div><div class="lbl">Comunidade</div><div>Poste “Procuro vocalista”, “Banda em formação”…</div></div></div>
      </div>
      <div class="card" style="padding:12px">
        <div class="kpi"><div><div class="lbl">Busca avançada</div><div>Encontre músicos por cidade, instrumento, estilo e nível.</div></div></div>
      </div>
      <div class="card" style="padding:12px">
        <div class="kpi"><div><div class="lbl">Mensagens</div><div>Converse direto com músicos e bandas.</div></div></div>
      </div>
    </div>
  </div>
</div>

<?php render_footer();
