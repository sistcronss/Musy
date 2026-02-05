<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    header('Location: /profile.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    $artisticName = trim((string)($_POST['artistic_name'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $state = strtoupper(trim((string)($_POST['state'] ?? '')));
    $musicalStyle = trim((string)($_POST['musical_style'] ?? ''));
    $instrument = trim((string)($_POST['instrument'] ?? ''));
    $level = (string)($_POST['level'] ?? 'iniciante');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Informe um e-mail válido.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
    }
    if ($password !== $password2) {
        $errors[] = 'As senhas não conferem.';
    }
    if ($artisticName === '' || $city === '' || $state === '' || $musicalStyle === '' || $instrument === '') {
        $errors[] = 'Preencha todos os campos obrigatórios do perfil.';
    }
    if (!preg_match('/^[A-Z]{2}$/', $state)) {
        $errors[] = 'Estado deve ser a sigla com 2 letras (ex: SP, RJ).' ;
    }
    if (!in_array($level, ['iniciante','intermediario','avancado'], true)) {
        $errors[] = 'Nível inválido.';
    }

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                $errors[] = 'Este e-mail já está cadastrado.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
                $stmt->execute([$email, $hash]);
                $userId = (int)$pdo->lastInsertId();

                $stmt = $pdo->prepare('INSERT INTO profiles (user_id, artistic_name, city, state, musical_style, instrument, level) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$userId, $artisticName, $city, $state, $musicalStyle, $instrument, $level]);

                // Plano básico ativo por padrão
                $planStmt = $pdo->prepare("SELECT id FROM plans WHERE slug='basico' LIMIT 1");
                $planStmt->execute();
                $plan = $planStmt->fetch();
                if ($plan) {
                    $stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, plan_id, status, started_at) VALUES (?, ?, 'active', NOW())");
                    $stmt->execute([$userId, (int)$plan['id']]);
                }

                $pdo->commit();

                login_user($userId);
                flash_set('success', 'Conta criada com sucesso. Complete seu perfil!');
                header('Location: /profile.php');
                exit;
            }
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $errors[] = 'Erro ao cadastrar. Tente novamente.';
        }
    }
}

render_header('Criar conta');
?>

<h1 class="h1">Crie sua conta</h1>
<p class="sub">Entre para a comunidade e conecte-se com músicos e bandas do Brasil.</p>

<form method="post" class="grid grid--2">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

  <div class="card">
    <h2 class="card__title">Acesso</h2>
    <?php if ($errors): ?>
      <div class="alert alert--error">
        <?= e(implode(' ', $errors)) ?>
      </div>
    <?php endif; ?>

    <label class="label">E-mail</label>
    <input class="input" type="email" name="email" required value="<?= e((string)($_POST['email'] ?? '')) ?>">

    <div class="row">
      <div style="flex:1">
        <label class="label">Senha</label>
        <input class="input" type="password" name="password" required>
      </div>
      <div style="flex:1">
        <label class="label">Confirmar senha</label>
        <input class="input" type="password" name="password2" required>
      </div>
    </div>
  </div>

  <div class="card">
    <h2 class="card__title">Seu perfil musical</h2>

    <label class="label">Nome artístico</label>
    <input class="input" name="artistic_name" required value="<?= e((string)($_POST['artistic_name'] ?? '')) ?>">

    <div class="row">
      <div style="flex:1">
        <label class="label">Cidade</label>
        <input class="input" name="city" required value="<?= e((string)($_POST['city'] ?? '')) ?>">
      </div>
      <div style="flex:0.5">
        <label class="label">Estado (UF)</label>
        <input class="input" name="state" maxlength="2" required value="<?= e((string)($_POST['state'] ?? '')) ?>">
      </div>
    </div>

    <label class="label">Estilo musical</label>
    <input class="input" name="musical_style" required placeholder="Ex: Rock, Sertanejo, Gospel..." value="<?= e((string)($_POST['musical_style'] ?? '')) ?>">

    <div class="row">
      <div style="flex:1">
        <label class="label">Instrumento / Função</label>
        <input class="input" name="instrument" required placeholder="Ex: Vocal, Guitarra, Bateria..." value="<?= e((string)($_POST['instrument'] ?? '')) ?>">
      </div>
      <div style="flex:1">
        <label class="label">Nível</label>
        <select name="level" class="input">
          <?php $lvl = (string)($_POST['level'] ?? 'iniciante'); ?>
          <option value="iniciante" <?= $lvl==='iniciante'?'selected':'' ?>>Iniciante</option>
          <option value="intermediario" <?= $lvl==='intermediario'?'selected':'' ?>>Intermediário</option>
          <option value="avancado" <?= $lvl==='avancado'?'selected':'' ?>>Avançado</option>
        </select>
      </div>
    </div>

    <p class="sub" style="margin:12px 0 0">Dica: depois você pode adicionar foto e redes sociais.</p>
  </div>

  <div class="grid-span form-actions">
    <button class="btn btn-primary" type="submit">Criar conta</button>
    <a class="btn btn-secondary" href="/login.php">Já tenho conta</a>
  </div>
</form>

<?php render_footer();
