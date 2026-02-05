<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

require_login();

$me = current_user();
$meId = current_user_id();

$viewId = isset($_GET['id']) ? (int)$_GET['id'] : $meId;
$tab = (string)($_GET['tab'] ?? 'profile');

// Carrega perfil visualizado
$stmt = db()->prepare("SELECT u.id, u.email, u.role, u.is_active, p.*
                       FROM users u JOIN profiles p ON p.user_id=u.id
                       WHERE u.id=? LIMIT 1");
$stmt->execute([$viewId]);
$profile = $stmt->fetch();
if (!$profile || !(int)$profile['is_active']) {
    http_response_code(404);
    exit('Perfil não encontrado.');
}

$isMine = ($viewId === $meId);

// Atualizar perfil (somente o próprio)
if ($isMine && $_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'update_profile') {
    require_csrf();

    $artisticName = trim((string)($_POST['artistic_name'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $state = strtoupper(trim((string)($_POST['state'] ?? '')));
    $musicalStyle = trim((string)($_POST['musical_style'] ?? ''));
    $instrument = trim((string)($_POST['instrument'] ?? ''));
    $level = (string)($_POST['level'] ?? 'iniciante');
    $bio = trim((string)($_POST['bio'] ?? ''));

    $instagram = trim((string)($_POST['instagram'] ?? ''));
    $youtube = trim((string)($_POST['youtube'] ?? ''));
    $spotify = trim((string)($_POST['spotify'] ?? ''));
    $soundcloud = trim((string)($_POST['soundcloud'] ?? ''));
    $website = trim((string)($_POST['website'] ?? ''));

    if ($artisticName === '' || $city === '' || $state === '' || $musicalStyle === '' || $instrument === '') {
        flash_set('error', 'Preencha os campos obrigatórios.');
        header('Location: /profile.php');
        exit;
    }
    if (!preg_match('/^[A-Z]{2}$/', $state)) {
        flash_set('error', 'Estado deve ser a sigla com 2 letras (ex: SP).');
        header('Location: /profile.php');
        exit;
    }
    if (!in_array($level, ['iniciante','intermediario','avancado'], true)) {
        flash_set('error', 'Nível inválido.');
        header('Location: /profile.php');
        exit;
    }

    $photoPath = (string)$profile['photo_path'];
    if (!empty($_FILES['photo']['name'] ?? '')) {
        $file = $_FILES['photo'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $maxSize = 3 * 1024 * 1024;
            if (($file['size'] ?? 0) > $maxSize) {
                flash_set('error', 'Imagem muito grande (máx. 3MB).');
                header('Location: /profile.php');
                exit;
            }

            $tmp = (string)$file['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) {
                flash_set('error', 'Formato de imagem inválido (use JPG/PNG/WebP).');
                header('Location: /profile.php');
                exit;
            }

            $ext = $allowed[$mime];
            $name = 'u' . $meId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $destRel = '/assets/images/uploads/' . $name;
            $destAbs = __DIR__ . $destRel;

            if (!move_uploaded_file($tmp, $destAbs)) {
                flash_set('error', 'Falha ao salvar a imagem.');
                header('Location: /profile.php');
                exit;
            }
            $photoPath = $destRel;
        }
    }

    $sql = "UPDATE profiles
            SET artistic_name=?, city=?, state=?, musical_style=?, instrument=?, level=?, bio=?, photo_path=?,
                instagram=?, youtube=?, spotify=?, soundcloud=?, website=?, updated_at=NOW()
            WHERE user_id=?";
    $stmt = db()->prepare($sql);
    $stmt->execute([
        $artisticName, $city, $state, $musicalStyle, $instrument, $level, $bio ?: null, $photoPath ?: null,
        $instagram ?: null, $youtube ?: null, $spotify ?: null, $soundcloud ?: null, $website ?: null,
        $meId
    ]);

    flash_set('success', 'Perfil atualizado.');
    header('Location: /profile.php');
    exit;
}

// Enviar mensagem (para outro usuário)
if (!$isMine && $_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'send_message') {
    require_csrf();
    $body = trim((string)($_POST['body'] ?? ''));
    if ($body === '') {
        flash_set('error', 'Digite uma mensagem.');
        header('Location: /profile.php?id=' . $viewId);
        exit;
    }

    $stmt = db()->prepare('INSERT INTO messages (sender_id, receiver_id, body) VALUES (?, ?, ?)');
    $stmt->execute([$meId, $viewId, $body]);

    flash_set('success', 'Mensagem enviada!');
    header('Location: /profile.php?id=' . $viewId);
    exit;
}

// Mensagens (inbox + conversa)
$conversationWith = isset($_GET['with']) ? (int)$_GET['with'] : 0;

$inboxSql = "
  SELECT other.id AS other_id, otherp.artistic_name,
         MAX(m.created_at) AS last_at,
         SUM(CASE WHEN m.receiver_id = ? AND m.read_at IS NULL THEN 1 ELSE 0 END) AS unread
  FROM messages m
  JOIN users other ON other.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
  JOIN profiles otherp ON otherp.user_id = other.id
  WHERE (m.sender_id = ? AND m.deleted_by_sender = 0)
     OR (m.receiver_id = ? AND m.deleted_by_receiver = 0)
  GROUP BY other.id, otherp.artistic_name
  ORDER BY last_at DESC
";
$inboxStmt = db()->prepare($inboxSql);
$inboxStmt->execute([$meId, $meId, $meId, $meId]);
$inbox = $inboxStmt->fetchAll();

$thread = [];
if ($tab === 'messages' && $conversationWith > 0) {
    $threadSql = "
      SELECT m.*, sp.artistic_name AS sender_name
      FROM messages m
      JOIN profiles sp ON sp.user_id = m.sender_id
      WHERE ((m.sender_id = ? AND m.receiver_id = ?) AND m.deleted_by_sender = 0)
         OR ((m.sender_id = ? AND m.receiver_id = ?) AND m.deleted_by_receiver = 0)
      ORDER BY m.created_at ASC
      LIMIT 200
    ";
    $stmt = db()->prepare($threadSql);
    $stmt->execute([$meId, $conversationWith, $conversationWith, $meId]);
    $thread = $stmt->fetchAll();

    // Marca como lida
    $stmt = db()->prepare('UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND sender_id = ? AND read_at IS NULL');
    $stmt->execute([$meId, $conversationWith]);
}

$plan = active_plan_for_user($viewId);

render_header($isMine ? 'Meu perfil' : ('Perfil de ' . (string)$profile['artistic_name']));
?>

<div class="grid grid--2">
  <section class="card">
    <div style="display:flex;gap:14px;align-items:center">
      <img class="avatar" alt="Foto" src="<?= e((string)($profile['photo_path'] ?: '/assets/images/default-avatar.svg')) ?>" onerror="this.src='/assets/images/default-avatar.svg'">
      <div style="min-width:0">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <h1 class="h1" style="margin:0;font-size:22px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e((string)$profile['artistic_name']) ?></h1>
          <?php if ($plan && in_array($plan['slug'], ['destaque','premium'], true)): ?>
            <span class="badge">Destaque</span>
          <?php endif; ?>
        </div>
        <p class="sub" style="margin:6px 0 0"><?= e((string)$profile['city']) ?>/<?= e((string)$profile['state']) ?> • <?= e((string)$profile['instrument']) ?> • <?= e((string)$profile['musical_style']) ?></p>
        <p class="sub" style="margin:2px 0 0">Nível: <?= e((string)$profile['level']) ?></p>
      </div>
    </div>

    <?php if (!empty($profile['bio'])): ?>
      <div style="margin-top:12px" class="card">
        <div class="card__title">Sobre</div>
        <div class="sub" style="color:var(--text);white-space:pre-wrap"><?= e((string)$profile['bio']) ?></div>
      </div>
    <?php endif; ?>

    <div style="margin-top:12px" class="card">
      <div class="card__title">Redes sociais</div>
      <div class="list" style="gap:8px">
        <?php
          $links = [
            'Instagram' => (string)($profile['instagram'] ?? ''),
            'YouTube' => (string)($profile['youtube'] ?? ''),
            'Spotify' => (string)($profile['spotify'] ?? ''),
            'SoundCloud' => (string)($profile['soundcloud'] ?? ''),
            'Website' => (string)($profile['website'] ?? ''),
          ];
          $hasAny = false;
          foreach ($links as $label => $url) {
            if ($url) { $hasAny = true; break; }
          }
        ?>
        <?php if (!$hasAny): ?>
          <div class="sub">Nenhum link informado.</div>
        <?php else: ?>
          <?php foreach ($links as $label => $url): ?>
            <?php if ($url): ?>
              <a class="btn btn--ghost" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?></a>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$isMine): ?>
      <div style="margin-top:12px" class="card">
        <div class="card__title">Enviar mensagem</div>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="send_message">
          <label class="label">Mensagem</label>
          <textarea class="input" name="body" placeholder="Escreva sua mensagem..."></textarea>
          <div style="margin-top:10px">
            <button class="btn" type="submit">Enviar</button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </section>

  <aside class="card">
    <?php if ($isMine): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px">
        <a class="btn <?= $tab==='profile'?'':'btn--ghost' ?>" href="/profile.php">Perfil</a>
        <a class="btn <?= $tab==='messages'?'':'btn--ghost' ?>" href="/profile.php?tab=messages">Mensagens</a>
      </div>

      <?php if ($tab === 'messages'): ?>
        <h2 class="card__title">Mensagens</h2>
        <p class="sub">Selecione uma conversa na sua caixa de entrada.</p>

        <div class="grid" style="grid-template-columns: 1fr; gap:12px">
          <div class="card">
            <div class="card__title">Caixa de entrada</div>
            <?php if (!$inbox): ?>
              <div class="sub">Sem mensagens ainda.</div>
            <?php else: ?>
              <div class="list">
                <?php foreach ($inbox as $c): ?>
                  <a class="card" href="/profile.php?tab=messages&with=<?= (int)$c['other_id'] ?>" style="padding:12px">
                    <div style="display:flex;justify-content:space-between;gap:10px;align-items:center">
                      <div style="font-weight:750"><?= e((string)$c['artistic_name']) ?></div>
                      <?php if ((int)$c['unread'] > 0): ?>
                        <span class="badge"><?= (int)$c['unread'] ?> nova(s)</span>
                      <?php endif; ?>
                    </div>
                    <div class="sub" style="margin-top:4px">Última: <?= e(date('d/m/Y H:i', strtotime((string)$c['last_at']))) ?></div>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="card">
            <div class="card__title">Conversa</div>
            <?php if ($conversationWith <= 0): ?>
              <div class="sub">Abra uma conversa para visualizar as mensagens.</div>
            <?php else: ?>
              <div class="list" style="gap:8px;max-height:380px;overflow:auto">
                <?php foreach ($thread as $m): ?>
                  <?php $mine = ((int)$m['sender_id'] === $meId); ?>
                  <div class="card" style="padding:10px;border-color:<?= $mine ? 'rgba(34,197,94,.25)' : 'rgba(255,255,255,.10)' ?>">
                    <div class="sub" style="display:flex;justify-content:space-between;gap:10px">
                      <span><?= e((string)$m['sender_name']) ?></span>
                      <span><?= e(date('d/m H:i', strtotime((string)$m['created_at']))) ?></span>
                    </div>
                    <div style="margin-top:6px;white-space:pre-wrap"><?= e((string)$m['body']) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>

              <form method="post" action="/profile.php?tab=messages&with=<?= $conversationWith ?>" style="margin-top:10px">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_message">
                <textarea class="input" name="body" placeholder="Escreva e envie..."></textarea>
                <div style="margin-top:10px">
                  <button class="btn" type="submit">Enviar</button>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </div>

      <?php else: ?>
        <h2 class="card__title">Editar perfil</h2>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_profile">

          <label class="label">Foto</label>
          <input class="input" type="file" name="photo" accept="image/*">

          <label class="label">Nome artístico</label>
          <input class="input" name="artistic_name" required value="<?= e((string)$profile['artistic_name']) ?>">

          <div class="row">
            <div style="flex:1">
              <label class="label">Cidade</label>
              <input class="input" name="city" required value="<?= e((string)$profile['city']) ?>">
            </div>
            <div style="flex:0.5">
              <label class="label">Estado (UF)</label>
              <input class="input" name="state" maxlength="2" required value="<?= e((string)$profile['state']) ?>">
            </div>
          </div>

          <label class="label">Estilo musical</label>
          <input class="input" name="musical_style" required value="<?= e((string)$profile['musical_style']) ?>">

          <div class="row">
            <div style="flex:1">
              <label class="label">Instrumento / Função</label>
              <input class="input" name="instrument" required value="<?= e((string)$profile['instrument']) ?>">
            </div>
            <div style="flex:1">
              <label class="label">Nível</label>
              <select name="level" class="input">
                <option value="iniciante" <?= $profile['level']==='iniciante'?'selected':'' ?>>Iniciante</option>
                <option value="intermediario" <?= $profile['level']==='intermediario'?'selected':'' ?>>Intermediário</option>
                <option value="avancado" <?= $profile['level']==='avancado'?'selected':'' ?>>Avançado</option>
              </select>
            </div>
          </div>

          <label class="label">Bio</label>
          <textarea class="input" name="bio" placeholder="Conte um pouco sobre você..."><?= e((string)($profile['bio'] ?? '')) ?></textarea>

          <div class="row">
            <div style="flex:1">
              <label class="label">Instagram</label>
              <input class="input" name="instagram" value="<?= e((string)($profile['instagram'] ?? '')) ?>">
            </div>
            <div style="flex:1">
              <label class="label">YouTube</label>
              <input class="input" name="youtube" value="<?= e((string)($profile['youtube'] ?? '')) ?>">
            </div>
          </div>

          <div class="row">
            <div style="flex:1">
              <label class="label">Spotify</label>
              <input class="input" name="spotify" value="<?= e((string)($profile['spotify'] ?? '')) ?>">
            </div>
            <div style="flex:1">
              <label class="label">SoundCloud</label>
              <input class="input" name="soundcloud" value="<?= e((string)($profile['soundcloud'] ?? '')) ?>">
            </div>
          </div>

          <label class="label">Website</label>
          <input class="input" name="website" value="<?= e((string)($profile['website'] ?? '')) ?>">

          <div style="margin-top:14px">
            <button class="btn" type="submit">Salvar</button>
          </div>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <h2 class="card__title">Ações</h2>
      <div class="list">
        <a class="btn btn--ghost" href="/search.php">Buscar mais músicos</a>
        <a class="btn btn--ghost" href="/community.php">Ver comunidade</a>
      </div>
    <?php endif; ?>
  </aside>
</div>

<?php render_footer();
